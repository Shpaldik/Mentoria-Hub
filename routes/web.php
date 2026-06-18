<?php

use App\Http\Controllers\AiCoachController;
use App\Http\Controllers\AdminAiController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\CourseController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LessonController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OpportunityController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/locale/{locale}', LocaleController::class)->name('locale.switch');

Route::get('/opportunities', [OpportunityController::class, 'index'])->name('opportunities.index');
Route::get('/opportunities/{opportunity}', [OpportunityController::class, 'show'])->name('opportunities.show');

Route::get('/courses', [CourseController::class, 'index'])->name('courses.index');
Route::get('/courses/{course}', [CourseController::class, 'show'])->name('courses.show');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'onboarded'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.show');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');

    Route::post('/opportunities/{opportunity}/toggle-save', [OpportunityController::class, 'toggleSave'])->name('opportunities.toggle-save');
    Route::post('/opportunities/{opportunity}/comments', [OpportunityController::class, 'storeComment'])->name('opportunities.comments.store');
    Route::get('/opportunities/{opportunity}/calendar.ics', [CalendarController::class, 'opportunity'])->name('opportunities.calendar');
    Route::get('/opportunities/{opportunity}/apply', [OpportunityController::class, 'apply'])->name('opportunities.apply');
    Route::post('/opportunities/{opportunity}/apply', [OpportunityController::class, 'submitApplication'])->name('opportunities.apply.submit');
    Route::get('/calendar/saved.ics', [CalendarController::class, 'saved'])->name('calendar.saved');
    Route::post('/courses/{course}/enroll', [CourseController::class, 'enroll'])->name('courses.enroll');
    Route::post('/courses/{course}/reviews', [CourseController::class, 'storeReview'])->name('courses.reviews.store');
    Route::get('/courses/{course}/certificate', [CertificateController::class, 'show'])->name('courses.certificate');
    Route::get('/courses/{course}/lessons/{lesson}', [LessonController::class, 'show'])->name('lessons.show');
    Route::post('/courses/{course}/lessons/{lesson}/complete', [LessonController::class, 'complete'])->name('lessons.complete.scoped');
    Route::get('/courses/{course}/lessons/{lesson}/assignments/{assignment}', [AssignmentController::class, 'show'])->name('assignments.show');
    Route::post('/courses/{course}/lessons/{lesson}/assignments/{assignment}/run', [AssignmentController::class, 'run'])->name('assignments.run');
    Route::post('/courses/{course}/lessons/{lesson}/assignments/{assignment}/submit', [AssignmentController::class, 'submit'])->name('assignments.submit');
    Route::post('/lessons/{lesson}/complete', [CourseController::class, 'completeLesson'])->name('lessons.complete');
    Route::post('/lessons/{lesson}/quiz', [CourseController::class, 'submitQuiz'])->name('lessons.quiz.submit');
    Route::get('/api/ai-coach/history', [AiCoachController::class, 'history'])->name('ai-coach.history');
    Route::post('/api/ai-coach/send', [AiCoachController::class, 'send'])->name('ai-coach.send');
    Route::delete('/api/ai-coach/history', [AiCoachController::class, 'destroy'])->name('ai-coach.destroy');
    Route::post('/api/ai-coach', AiCoachController::class)->name('ai-coach');

    Route::middleware('admin')->prefix('admin/ai')->name('admin.ai.')->group(function () {
        Route::post('/generate-description', [AdminAiController::class, 'generateDescription'])->name('generate-description');
        Route::post('/generate-cover', [AdminAiController::class, 'generateCover'])->name('generate-cover');
    });

    Route::redirect('/admin/dashboard', '/admin')->middleware('admin')->name('admin.dashboard.redirect');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
