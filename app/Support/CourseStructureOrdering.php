<?php

namespace App\Support;

use App\Models\Lesson;
use App\Models\Module;
use Illuminate\Support\Str;

class CourseStructureOrdering
{
    public static function nextLessonOrder(?int $courseId, ?int $ignoreLessonId = null): int
    {
        if (! $courseId) {
            return 1;
        }

        $maxOrder = Lesson::query()
            ->where('course_id', $courseId)
            ->when($ignoreLessonId, fn ($query) => $query->whereKeyNot($ignoreLessonId))
            ->max('order');

        return ((int) $maxOrder) + 1;
    }

    public static function nextModuleOrder(?int $courseId): int
    {
        if (! $courseId) {
            return 1;
        }

        return ((int) Module::query()->where('course_id', $courseId)->max('order')) + 1;
    }

    public static function normalizeLessonData(array $data, ?int $ignoreLessonId = null): array
    {
        $courseId = filled($data['course_id'] ?? null) ? (int) $data['course_id'] : null;

        if (! $courseId) {
            return $data;
        }

        $data['module_id'] = self::moduleBelongsToCourse($data['module_id'] ?? null, $courseId)
            ? $data['module_id']
            : null;

        $requestedOrder = filled($data['order'] ?? null) ? (int) $data['order'] : null;
        $duplicateOrder = $requestedOrder
            ? Lesson::query()
                ->where('course_id', $courseId)
                ->where('order', $requestedOrder)
                ->when($ignoreLessonId, fn ($query) => $query->whereKeyNot($ignoreLessonId))
                ->exists()
            : false;

        if (! $requestedOrder || $duplicateOrder) {
            $data['order'] = self::nextLessonOrder($courseId, $ignoreLessonId);
        }

        if (blank($data['slug'] ?? null) && filled($data['title'] ?? null)) {
            $data['slug'] = Str::slug($data['title']);
        }

        return $data;
    }

    public static function normalizeModuleData(array $data): array
    {
        $courseId = filled($data['course_id'] ?? null) ? (int) $data['course_id'] : null;

        if ($courseId && blank($data['order'] ?? null)) {
            $data['order'] = self::nextModuleOrder($courseId);
        }

        return $data;
    }

    private static function moduleBelongsToCourse(mixed $moduleId, int $courseId): bool
    {
        if (blank($moduleId)) {
            return true;
        }

        return Module::query()
            ->whereKey($moduleId)
            ->where('course_id', $courseId)
            ->exists();
    }
}
