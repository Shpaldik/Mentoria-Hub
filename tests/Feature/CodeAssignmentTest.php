<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\AssignmentTest;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CodeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_run_public_code_tests_without_saving_submission(): void
    {
        [$user, $course, $lesson, $assignment] = $this->codeAssignmentFixture();

        $this->actingAs($user)
            ->postJson(route('assignments.run', [$course, $lesson, $assignment]), [
                'language' => 'python',
                'code' => "a, b = map(int, input().split())\nprint(a + b)\n",
            ])
            ->assertOk()
            ->assertJsonPath('status', 'passed')
            ->assertJsonPath('passed_tests', 1)
            ->assertJsonPath('total_tests', 1);

        $this->assertDatabaseMissing('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $user->id,
        ]);
    }

    public function test_student_can_submit_code_and_complete_lesson_when_tests_pass(): void
    {
        [$user, $course, $lesson, $assignment] = $this->codeAssignmentFixture();

        $this->actingAs($user)
            ->post(route('assignments.submit', [$course, $lesson, $assignment]), [
                'language' => 'python',
                'code' => "a, b = map(int, input().split())\nprint(a + b)\n",
            ])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('assignment_submissions', [
            'assignment_id' => $assignment->id,
            'student_id' => $user->id,
            'runner_status' => 'passed',
            'score' => 100,
            'passed_tests' => 2,
            'total_tests' => 2,
        ]);

        $this->assertDatabaseHas('assignment_test_results', [
            'status' => 'passed',
        ]);

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'progress' => 100,
        ]);

        $this->assertTrue(LessonProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->where('completed', true)->exists());
    }

    private function codeAssignmentFixture(): array
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['is_published' => true]);
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'is_free' => true,
            'order' => 1,
        ]);
        $assignment = Assignment::create([
            'lesson_id' => $lesson->id,
            'title' => 'Sum two numbers',
            'description' => 'Read two integers and print their sum.',
            'type' => 'code',
            'placement' => 'lesson',
            'code_language' => 'python',
            'starter_code' => "a, b = map(int, input().split())\n",
            'max_score' => 100,
            'time_limit_ms' => 2000,
            'compare_mode' => 'trim',
            'order' => 1,
            'is_published' => true,
        ]);

        AssignmentTest::create([
            'assignment_id' => $assignment->id,
            'name' => 'Public sample',
            'input' => "2 3\n",
            'expected_output' => "5\n",
            'is_hidden' => false,
            'points' => 1,
            'order' => 1,
        ]);

        AssignmentTest::create([
            'assignment_id' => $assignment->id,
            'name' => 'Hidden sample',
            'input' => "-5 7\n",
            'expected_output' => "2\n",
            'is_hidden' => true,
            'points' => 1,
            'order' => 2,
        ]);

        return [$user, $course, $lesson, $assignment];
    }
}
