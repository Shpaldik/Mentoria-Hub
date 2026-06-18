<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Models\CommunityPost;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Services\OpportunityFitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $categories = [
            'Programming' => 'Программирование',
            'STEM' => 'STEM',
            'Science' => 'Наука',
            'English/IELTS' => 'English / IELTS',
            'SAT-prep' => 'SAT',
            'Business' => 'Бизнес',
            'Finance' => 'Финансы',
            'Social Impact' => 'Social Impact',
        ];

        $courses = Course::query()
            ->where('is_published', true)
            ->with('teacher')
            ->withCount(['lessons', 'enrollments'])
            ->when($request->filled('difficulty'), fn ($query) => $query->where('difficulty_level', $request->string('difficulty')))
            ->when($request->filled('category') && array_key_exists((string) $request->input('category'), $categories), fn ($query) => $query->whereJsonContains('tags', (string) $request->input('category')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->string('search');
                $query->where(fn ($inner) => $inner
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%"));
            })
            ->latest()
            ->paginate(12);

        $enrollments = auth()->check()
            ? auth()->user()->enrollments()->with('course')->get()->keyBy('course_id')
            : collect();

        return view('courses.index', compact('courses', 'enrollments', 'categories'));
    }

    public function show(Request $request, Course $course, OpportunityFitService $fitService): View
    {
        abort_unless($course->is_published || auth()->user()?->hasRole(['admin', 'teacher']), 404);

        $course->load([
            'teacher',
            'modules' => fn ($query) => $query->orderBy('order'),
            'lessons' => fn ($query) => $query->orderBy('order')->with(['module', 'quiz']),
        ])->loadCount('enrollments');

        $enrollment = auth()->check()
            ? auth()->user()->enrollments()->where('course_id', $course->id)->first()
            : null;

        $completedLessonIds = auth()->check()
            ? auth()->user()->lessonProgress()
                ->whereIn('lesson_id', $course->lessons->pluck('id'))
                ->where('completed', true)
                ->pluck('lesson_id')
                ->all()
            : [];

        $completedCount = count($completedLessonIds);
        $totalLessons = $course->lessons->count();
        $progressPercent = $totalLessons > 0 ? (int) round(($completedCount / $totalLessons) * 100) : 0;
        $linkedOpportunities = $fitService->courseOpportunityLinks($course, auth()->user());
        $courseReviews = $course->reviews()
            ->whereNull('parent_id')
            ->with(['user', 'replies.user'])
            ->latest()
            ->get();
        $averageRating = $courseReviews->whereNotNull('rating')->avg('rating');

        return view('courses.show', compact('course', 'enrollment', 'completedLessonIds', 'progressPercent', 'linkedOpportunities', 'courseReviews', 'averageRating'));
    }

    public function enroll(Course $course): RedirectResponse
    {
        Enrollment::firstOrCreate(
            ['user_id' => auth()->id(), 'course_id' => $course->id],
            ['progress' => 0, 'started_at' => now()],
        );

        $firstLesson = $course->lessons()->orderBy('order')->first();

        if ($firstLesson) {
            return redirect()->route('lessons.show', [$course, $firstLesson])
                ->with('status', __('messages.enrolled_success'));
        }

        return redirect()->route('courses.show', $course)->with('status', __('messages.enrolled_success'));
    }

    public function completeLesson(Lesson $lesson): RedirectResponse
    {
        $user = auth()->user();

        Enrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $lesson->course_id],
            ['progress' => 0, 'started_at' => now()],
        );

        LessonProgress::updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            ['completed' => true, 'completed_at' => now()],
        );

        $this->refreshCourseProgress($user->id, $lesson->course);

        return redirect()
            ->route('lessons.show', [$lesson->course, $lesson])
            ->with('status', __('messages.lesson_completed'));
    }

    public function submitQuiz(Request $request, Lesson $lesson): RedirectResponse|\Illuminate\Http\JsonResponse
    {
        $lesson->load(['quiz', 'course.lessons']);

        abort_unless($lesson->quiz, 404);

        $answers = $request->validate([
            'answers' => ['required', 'array'],
            'answers.*' => ['required', 'integer'],
        ])['answers'];

        $questions = $lesson->quiz->questions;
        $questionResults = collect($questions)->map(function (array $question, int $index) use ($answers) {
            $selectedIndex = array_key_exists($index, $answers) ? (int) $answers[$index] : null;
            $correctIndex = (int) $question['correct_index'];

            return [
                'index' => $index,
                'selected_index' => $selectedIndex,
                'correct_index' => $correctIndex,
                'is_correct' => $selectedIndex === $correctIndex,
            ];
        });

        $score = $questionResults->where('is_correct', true)->count();
        $total = count($questions);

        $savedAnswers = collect($answers)
            ->mapWithKeys(fn ($answer, $index) => [(string) $index => (int) $answer])
            ->all();

        $user = auth()->user();

        Enrollment::firstOrCreate(
            ['user_id' => $user->id, 'course_id' => $lesson->course_id],
            ['progress' => 0, 'started_at' => now()],
        );

        LessonProgress::updateOrCreate(
            ['user_id' => $user->id, 'lesson_id' => $lesson->id],
            [
                'completed' => true,
                'completed_at' => now(),
                'quiz_answers' => $savedAnswers,
                'quiz_score' => $score,
                'quiz_total' => $total,
                'quiz_submitted_at' => now(),
            ],
        );

        $this->refreshCourseProgress($user->id, $lesson->course);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('messages.quiz_saved'),
                'score' => $score,
                'total' => $total,
                'result_text' => __('messages.quiz_result', [
                    'score' => $score,
                    'total' => $total,
                ]),
                'questions' => $questionResults->values(),
            ]);
        }

        return redirect()
            ->to(route('lessons.show', [$lesson->course, $lesson]).'#quiz')
            ->with('quiz_result', [
                'score' => $score,
                'total' => $total,
            ]);
    }

    public function storeReview(Request $request, Course $course): RedirectResponse
    {
        $data = $this->validateCommunityPost($request, 'course_review');
        $parent = $this->resolveParentPost($data['parent_id'] ?? null, $course, 'course_review');

        $course->communityPosts()->create([
            'user_id' => $request->user()->id,
            'parent_id' => $parent?->id,
            'type' => 'course_review',
            'rating' => $parent ? null : $data['rating'],
            'sticker' => $data['sticker'] ?? null,
            'body' => $data['body'],
        ]);

        return redirect()
            ->to(route('courses.show', $course).'#reviews')
            ->with('status', $parent ? __('messages.reply_added') : __('messages.review_added'));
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

    private function validateCommunityPost(Request $request, string $type): array
    {
        return $request->validate([
            'body' => ['required', 'string', 'min:3', 'max:1200'],
            'rating' => [$type === 'course_review' && ! $request->filled('parent_id') ? 'required' : 'nullable', 'integer', 'between:1,5'],
            'sticker' => ['nullable', 'string', 'in:'.implode(',', CommunityPost::STICKERS)],
            'parent_id' => ['nullable', 'integer', 'exists:community_posts,id'],
        ]);
    }

    private function resolveParentPost(?int $parentId, Course $course, string $type): ?CommunityPost
    {
        if (! $parentId) {
            return null;
        }

        abort_unless(auth()->user()?->hasRole(['admin', 'teacher']), 403);

        return CommunityPost::query()
            ->whereKey($parentId)
            ->where('type', $type)
            ->whereNull('parent_id')
            ->where('commentable_type', $course->getMorphClass())
            ->where('commentable_id', $course->id)
            ->firstOrFail();
    }
}
