<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Support\CourseStructureOrdering;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCourseStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_lesson_data_uses_next_order_when_requested_order_is_taken(): void
    {
        $course = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $foreignModule = Module::create([
            'course_id' => $otherCourse->id,
            'title' => 'Wrong course module',
            'order' => 1,
        ]);

        Lesson::factory()->create([
            'course_id' => $course->id,
            'order' => 1,
        ]);

        $data = CourseStructureOrdering::normalizeLessonData([
            'course_id' => $course->id,
            'module_id' => $foreignModule->id,
            'title' => 'Введение в Python',
            'slug' => '',
            'order' => 1,
        ]);

        $this->assertSame(2, $data['order']);
        $this->assertNull($data['module_id']);
        $this->assertSame('vvedenie-v-python', $data['slug']);
    }

    public function test_lesson_data_keeps_available_order_and_valid_module(): void
    {
        $course = Course::factory()->create();
        $module = Module::create([
            'course_id' => $course->id,
            'title' => 'Python basics',
            'order' => 1,
        ]);

        Lesson::factory()->create([
            'course_id' => $course->id,
            'order' => 1,
        ]);

        $data = CourseStructureOrdering::normalizeLessonData([
            'course_id' => $course->id,
            'module_id' => $module->id,
            'title' => 'Second lesson',
            'slug' => 'second-lesson',
            'order' => 7,
        ]);

        $this->assertSame(7, $data['order']);
        $this->assertSame($module->id, $data['module_id']);
    }
}
