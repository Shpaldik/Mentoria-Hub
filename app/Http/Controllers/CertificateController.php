<?php

namespace App\Http\Controllers;

use App\Models\Course;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function show(Course $course): View
    {
        $user = auth()->user();
        $enrollment = $user->enrollments()
            ->where('course_id', $course->id)
            ->firstOrFail();

        abort_unless($enrollment->progress >= 100 || $user->hasRole(['admin', 'teacher']), 403);

        return view('courses.certificate', [
            'course' => $course,
            'user' => $user,
            'enrollment' => $enrollment,
            'issuedAt' => $enrollment->completed_at ?? now(),
        ]);
    }
}
