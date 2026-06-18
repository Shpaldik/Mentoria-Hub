<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Services\OpportunityFitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class LessonController extends Controller
{
    public function show(Course $course, Lesson $lesson, OpportunityFitService $fitService): View|RedirectResponse
    {
        abort_unless($course->is_published || auth()->user()?->hasRole(['admin', 'teacher']), 404);
        abort_unless($lesson->course_id === $course->id, 404);

        $user = auth()->user();
        $isStaff = $user?->hasRole(['teacher', 'admin']) ?? false;
        $isEnrolled = $user
            ? Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists()
            : false;

        if (! $isStaff && ! $isEnrolled && ! $lesson->is_free) {
            return redirect()->route('courses.show', $course)
                ->with('error', 'Запишитесь на курс, чтобы просмотреть этот урок.');
        }

        $lesson->load([
            'contents' => fn ($query) => $query->orderBy('order'),
            'quiz',
            'assignments' => fn ($query) => $query
                ->where('is_published', true)
                ->orderBy('order')
                ->with(['submissions' => fn ($submissionQuery) => $submissionQuery->where('student_id', $user?->id)]),
        ]);
        $course->load(['lessons' => fn ($query) => $query->orderBy('order')->with('module')]);

        $isCompleted = $user
            ? LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->where('completed', true)->exists()
            : false;
        $quizProgress = $user
            ? LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->first()
            : null;

        $completedLessonIds = $user
            ? LessonProgress::where('user_id', $user->id)
                ->whereIn('lesson_id', $course->lessons->pluck('id'))
                ->where('completed', true)
                ->pluck('lesson_id')
                ->all()
            : [];

        $lessons = $course->lessons->values();
        $currentIndex = $lessons->search(fn (Lesson $courseLesson) => $courseLesson->id === $lesson->id);
        $prevLesson = $currentIndex > 0 ? $lessons[$currentIndex - 1] : null;
        $nextLesson = $currentIndex !== false && $currentIndex < $lessons->count() - 1 ? $lessons[$currentIndex + 1] : null;
        $linkedOpportunities = $fitService->courseOpportunityLinks($course, $user, 2);

        return view('lessons.show', compact(
            'course',
            'lesson',
            'isCompleted',
            'completedLessonIds',
            'prevLesson',
            'nextLesson',
            'isEnrolled',
            'isStaff',
            'linkedOpportunities',
            'quizProgress',
        ));
    }

    public function complete(Course $course, Lesson $lesson): RedirectResponse
    {
        abort_unless($lesson->course_id === $course->id, 404);

        $user = auth()->user();

        Enrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $course->id],
            ['progress' => 0, 'started_at' => now()],
        );

        LessonProgress::updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            ['completed' => true, 'completed_at' => now()],
        );

        $this->refreshCourseProgress($user->id, $course);

        return back()->with('status', __('messages.lesson_completed'));
    }

    private function refreshCourseProgress(int $userId, Course $course): void
    {
        $lessonIds = $course->lessons()->pluck('id');
        $total = $lessonIds->count();
        $completed = LessonProgress::query()
            ->where('user_id', $userId)
            ->whereIn('lesson_id', $lessonIds)
            ->where('completed', true)
            ->count();

        Enrollment::query()
            ->where('user_id', $userId)
            ->where('course_id', $course->id)
            ->update([
                'progress' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                'completed_at' => $total > 0 && $completed === $total ? now() : null,
            ]);
    }
}
