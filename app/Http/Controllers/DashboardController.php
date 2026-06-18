<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Opportunity;
use App\Services\OpportunityFitService;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(OpportunityFitService $fitService): View
    {
        $user = auth()->user();
        $profileTags = collect($user->interests ?? [])
            ->merge($user->subjects ?? [])
            ->merge($user->goals ?? [])
            ->values()
            ->all();

        $savedOpportunities = $user->savedOpportunities()->orderBy('deadline')->get();
        $applications = $user->opportunityApplications()
            ->with('opportunity')
            ->latest('submitted_at')
            ->get();
        $enrollments = $user->enrollments()
            ->with(['course.lessons.assignments'])
            ->latest()
            ->get();

        $recommendedOpportunities = Opportunity::query()
            ->whereDate('deadline', '>=', now())
            ->orderBy('deadline')
            ->get()
            ->filter(fn (Opportunity $opportunity) => count(array_intersect($profileTags, $opportunity->tags ?? [])) > 0)
            ->take(4)
            ->map(fn (Opportunity $opportunity) => [
                'item' => $opportunity,
                'reason' => $this->recommendationReason($profileTags, $opportunity->tags ?? [], $opportunity->category),
            ]);

        $recommendedCourses = Course::query()
            ->withCount('lessons')
            ->get()
            ->filter(fn (Course $course) => count(array_intersect($profileTags, $course->tags ?? [])) > 0)
            ->take(3)
            ->map(fn (Course $course) => [
                'item' => $course,
                'reason' => $this->recommendationReason($profileTags, $course->tags ?? [], $course->difficulty_label),
            ]);

        $calendarEvents = $this->calendarEvents($savedOpportunities, $enrollments);
        $roadmapSteps = $this->roadmapSteps($savedOpportunities, $enrollments, $recommendedOpportunities, $recommendedCourses);
        $completedCertificates = $enrollments->filter(fn (Enrollment $enrollment) => $enrollment->progress >= 100);
        $topMatches = $fitService->topMatches($user, 3);
        $savedPipeline = $savedOpportunities->map(fn (Opportunity $opportunity) => [
            'item' => $opportunity,
            'fit' => $fitService->analyzeOpportunity($opportunity, $user),
            'readiness' => $fitService->readiness($opportunity, $user),
        ]);
        $nextAction = $fitService->dashboardNextAction($user);

        return view('dashboard', compact(
            'user',
            'savedOpportunities',
            'savedPipeline',
            'applications',
            'enrollments',
            'recommendedOpportunities',
            'recommendedCourses',
            'calendarEvents',
            'roadmapSteps',
            'completedCertificates',
            'topMatches',
            'nextAction',
        ));
    }

    private function recommendationReason(array $interests, array $tags, string $fallback): string
    {
        $matches = array_values(array_intersect($interests, $tags));

        if ($matches !== []) {
            return __('messages.recommended_because_tags', ['tags' => implode(' + ', array_slice($matches, 0, 3))]);
        }

        return __('messages.recommended_because_profile', ['profile' => $fallback]);
    }

    private function calendarEvents(Collection $savedOpportunities, Collection $enrollments): Collection
    {
        $opportunityEvents = $savedOpportunities->map(fn (Opportunity $opportunity) => [
            'type' => __('messages.nav_opportunities'),
            'title' => $opportunity->title,
            'date' => $opportunity->deadline,
            'url' => route('opportunities.show', $opportunity),
            'download_url' => route('opportunities.calendar', $opportunity),
            'days_left' => now()->startOfDay()->diffInDays($opportunity->deadline, false),
        ]);

        $assignmentEvents = $enrollments
            ->flatMap(fn (Enrollment $enrollment) => $enrollment->course->lessons
                ->flatMap(fn ($lesson) => $lesson->assignments->map(fn (Assignment $assignment) => [
                    'type' => __('messages.assignment'),
                    'title' => $assignment->title.' · '.$enrollment->course->title,
                    'date' => $assignment->due_at,
                    'url' => route('lessons.show', [$enrollment->course, $lesson]),
                    'download_url' => null,
                    'days_left' => $assignment->due_at ? now()->startOfDay()->diffInDays($assignment->due_at, false) : null,
                ])))
            ->filter(fn (array $event) => $event['date'] !== null && $event['days_left'] >= 0);

        return $opportunityEvents
            ->merge($assignmentEvents)
            ->sortBy('date')
            ->take(8)
            ->values();
    }

    private function roadmapSteps(Collection $savedOpportunities, Collection $enrollments, Collection $recommendedOpportunities, Collection $recommendedCourses): array
    {
        $steps = [];
        $activeEnrollment = $enrollments->first(fn (Enrollment $enrollment) => $enrollment->progress < 100);

        if ($activeEnrollment) {
            $completedIds = auth()->user()->lessonProgress()
                ->whereIn('lesson_id', $activeEnrollment->course->lessons->pluck('id'))
                ->where('completed', true)
                ->pluck('lesson_id')
                ->all();
            $nextLesson = $activeEnrollment->course->lessons->first(fn ($lesson) => ! in_array($lesson->id, $completedIds, true));

            $steps[] = [
                'label' => __('messages.roadmap_step_learning'),
                'title' => $nextLesson ? $nextLesson->title : $activeEnrollment->course->title,
                'meta' => $activeEnrollment->course->title.' · '.$activeEnrollment->progress.'%',
                'url' => $nextLesson ? route('lessons.show', [$activeEnrollment->course, $nextLesson]) : route('courses.show', $activeEnrollment->course),
            ];
        }

        if ($savedOpportunities->isNotEmpty()) {
            $opportunity = $savedOpportunities->first();
            $steps[] = [
                'label' => __('messages.roadmap_step_deadline'),
                'title' => $opportunity->title,
                'meta' => __('messages.deadline').': '.$opportunity->deadline->translatedFormat('d M Y'),
                'url' => route('opportunities.show', $opportunity),
            ];
        }

        if ($recommendedOpportunities->isNotEmpty()) {
            $opportunity = $recommendedOpportunities->first()['item'];
            $steps[] = [
                'label' => __('messages.roadmap_step_opportunity'),
                'title' => $opportunity->title,
                'meta' => $recommendedOpportunities->first()['reason'],
                'url' => route('opportunities.show', $opportunity),
            ];
        } elseif ($recommendedCourses->isNotEmpty()) {
            $course = $recommendedCourses->first()['item'];
            $steps[] = [
                'label' => __('messages.roadmap_step_course'),
                'title' => $course->title,
                'meta' => $recommendedCourses->first()['reason'],
                'url' => route('courses.show', $course),
            ];
        }

        $completed = $enrollments->first(fn (Enrollment $enrollment) => $enrollment->progress >= 100);

        if ($completed) {
            $steps[] = [
                'label' => __('messages.roadmap_step_certificate'),
                'title' => $completed->course->title,
                'meta' => __('messages.certificate_ready'),
                'url' => route('courses.certificate', $completed->course),
            ];
        }

        return array_slice($steps, 0, 4);
    }
}
