<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Services\CodeRunner\CodeRunnerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssignmentController extends Controller
{
    public function show(Course $course, Lesson $lesson, Assignment $assignment): View|RedirectResponse
    {
        abort_unless($course->is_published || auth()->user()?->hasRole(['admin', 'teacher']), 404);
        abort_unless($lesson->course_id === $course->id, 404);
        abort_unless($assignment->lesson_id === $lesson->id, 404);

        $user = auth()->user();
        $isStaff = $user->hasRole(['teacher', 'admin']);
        $isEnrolled = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists();

        if (! $isStaff && ! $isEnrolled && ! $lesson->is_free) {
            return redirect()->route('courses.show', $course)
                ->with('error', 'Запишитесь на курс, чтобы открыть задание.');
        }

        if (! $assignment->is_published && ! $isStaff) {
            abort(404);
        }

        $submission = AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->with(['testResults.test'])
            ->first();

        $assignment->loadMissing('codeTests');

        return view('assignments.show', [
            'course' => $course,
            'lesson' => $lesson,
            'assignment' => $assignment,
            'submission' => $submission,
            'canSubmit' => ! $isStaff,
        ]);
    }

    public function run(Request $request, Course $course, Lesson $lesson, Assignment $assignment, CodeRunnerService $runner): JsonResponse
    {
        $accessError = $this->guardStudentAccess($course, $lesson, $assignment, 'запустить задание');

        if ($accessError) {
            return response()->json(['message' => $accessError], 403);
        }

        abort_unless($assignment->isCodeAssignment(), 404);

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60000'],
            'language' => ['nullable', 'string', Rule::in(CodeRunnerService::supportedLanguages())],
        ]);

        $result = $runner->run($assignment, $data['code'], $data['language'] ?? null, includeHidden: false);

        return response()->json($this->studentResultPayload($result));
    }

    public function submit(Request $request, Course $course, Lesson $lesson, Assignment $assignment, CodeRunnerService $runner): RedirectResponse
    {
        $accessError = $this->guardStudentAccess($course, $lesson, $assignment, 'отправить задание');

        if ($accessError) {
            return redirect()->route('courses.show', $course)->with('error', $accessError);
        }

        if ($assignment->isCodeAssignment()) {
            return $this->submitCode($request, $course, $lesson, $assignment, $runner);
        }

        $data = $request->validate([
            'answer_text' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'max:20480'],
        ]);

        if (blank($data['answer_text'] ?? null) && ! $request->hasFile('attachment')) {
            return back()->with('error', 'Добавьте текст ответа или прикрепите файл.');
        }

        $submission = AssignmentSubmission::firstOrNew([
            'assignment_id' => $assignment->id,
            'student_id' => $user->id,
        ]);

        if ($request->hasFile('attachment')) {
            if ($submission->attachment_path) {
                Storage::disk('public')->delete($submission->attachment_path);
            }

            $submission->attachment_path = $request->file('attachment')->store('assignment-submissions', 'public');
        }

        $submission->answer_text = $data['answer_text'] ?? null;
        $submission->status = 'submitted';
        $submission->score = null;
        $submission->feedback = null;
        $submission->reviewed_at = null;
        $submission->submitted_at = now();
        $submission->save();

        return back()->with('status', 'Задание успешно отправлено.');
    }

    private function submitCode(Request $request, Course $course, Lesson $lesson, Assignment $assignment, CodeRunnerService $runner): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60000'],
            'language' => ['nullable', 'string', Rule::in(CodeRunnerService::supportedLanguages())],
        ]);

        $user = auth()->user();
        $existingAttempts = (int) AssignmentSubmission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->value('attempts_count');

        if ($assignment->attempts_limit && $existingAttempts >= $assignment->attempts_limit) {
            return back()->with('error', 'Лимит попыток по этому заданию уже исчерпан.');
        }

        $result = $runner->run($assignment, $data['code'], $data['language'] ?? null, includeHidden: true);

        DB::transaction(function () use ($assignment, $course, $lesson, $user, $data, $result): void {
            $submission = AssignmentSubmission::firstOrNew([
                'assignment_id' => $assignment->id,
                'student_id' => $user->id,
            ]);

            $submission->answer_text = null;
            $submission->code = $data['code'];
            $submission->language = $data['language'] ?? $assignment->code_language;
            $submission->status = 'reviewed';
            $submission->runner_status = $result['status'];
            $submission->stdout = $result['stdout'];
            $submission->stderr = $result['stderr'];
            $submission->execution_time_ms = $result['execution_time_ms'];
            $submission->memory_kb = $result['memory_kb'];
            $submission->passed_tests = $result['passed_tests'];
            $submission->total_tests = $result['total_tests'];
            $submission->attempts_count = ((int) $submission->attempts_count) + 1;
            $submission->score = $result['score'];
            $submission->feedback = $result['status'] === 'passed'
                ? 'Все тесты пройдены. Задание зачтено автоматически.'
                : "Пройдено тестов: {$result['passed_tests']} из {$result['total_tests']}.";
            $submission->submitted_at = now();
            $submission->reviewed_at = now();
            $submission->save();

            $submission->testResults()->delete();

            foreach ($result['tests'] as $testResult) {
                $submission->testResults()->create([
                    'assignment_test_id' => $testResult['assignment_test_id'],
                    'status' => $testResult['status'],
                    'actual_output' => $testResult['actual_output'],
                    'expected_output' => $testResult['expected_output'],
                    'stderr' => $testResult['stderr'],
                    'execution_time_ms' => $testResult['execution_time_ms'],
                    'memory_kb' => $testResult['memory_kb'],
                ]);
            }

            if ($result['status'] === 'passed') {
                Enrollment::firstOrCreate(
                    ['user_id' => $user->id, 'course_id' => $course->id],
                    ['progress' => 0, 'started_at' => now()],
                );

                LessonProgress::updateOrCreate(
                    ['user_id' => $user->id, 'lesson_id' => $lesson->id],
                    ['completed' => true, 'completed_at' => now()],
                );

                $this->refreshCourseProgress($user->id, $course);
            }
        });

        $message = $result['status'] === 'passed'
            ? "Верно: {$result['passed_tests']} из {$result['total_tests']} тестов, {$result['score']} баллов."
            : "Пока неверно: {$result['passed_tests']} из {$result['total_tests']} тестов, {$result['score']} баллов.";

        return back()->with($result['status'] === 'passed' ? 'status' : 'error', $message);
    }

    private function guardStudentAccess(Course $course, Lesson $lesson, Assignment $assignment, string $action): ?string
    {
        abort_unless($course->is_published || auth()->user()?->hasRole(['admin', 'teacher']), 404);
        abort_unless($lesson->course_id === $course->id, 404);
        abort_unless($assignment->lesson_id === $lesson->id, 404);

        $user = auth()->user();

        abort_if($user->hasRole(['teacher', 'admin']), 403);

        if (! $assignment->is_published) {
            abort(404);
        }

        $isEnrolled = Enrollment::where('user_id', $user->id)->where('course_id', $course->id)->exists();

        if (! $isEnrolled && ! $lesson->is_free) {
            return 'Запишитесь на курс, чтобы '.$action.'.';
        }

        return null;
    }

    private function studentResultPayload(array $result): array
    {
        return [
            'status' => $result['status'],
            'score' => $result['score'],
            'passed_tests' => $result['passed_tests'],
            'total_tests' => $result['total_tests'],
            'stdout' => $result['stdout'],
            'stderr' => $result['stderr'],
            'execution_time_ms' => $result['execution_time_ms'],
            'tests' => collect($result['tests'])->map(fn (array $test) => [
                'name' => $test['name'],
                'status' => $test['status'],
                'is_hidden' => $test['is_hidden'],
                'input' => $test['is_hidden'] ? null : $test['input'],
                'expected_output' => $test['is_hidden'] ? null : $test['expected_output'],
                'actual_output' => $test['actual_output'],
                'stderr' => $test['stderr'],
                'execution_time_ms' => $test['execution_time_ms'],
            ])->all(),
        ];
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
