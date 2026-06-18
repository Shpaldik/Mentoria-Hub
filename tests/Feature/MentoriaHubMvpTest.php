<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CommunityPost;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonProgress;
use App\Models\Opportunity;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MentoriaHubMvpTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_explains_platform_and_links_catalogs(): void
    {
        $course = Course::factory()->create([
            'title' => 'Programming Sprint',
            'is_published' => true,
        ]);
        Lesson::factory()->create(['course_id' => $course->id]);
        Opportunity::factory()->create([
            'title' => 'Smart Cities Hackathon',
            'category' => 'Programming',
            'format' => 'online',
            'deadline' => now()->addWeeks(3),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Не просто список ссылок')
            ->assertSee('Programming Sprint')
            ->assertSee('Smart Cities Hackathon')
            ->assertSee('Частые вопросы');
    }

    public function test_opportunities_catalog_can_be_viewed_and_saved(): void
    {
        $user = User::factory()->create();
        $opportunity = Opportunity::factory()->create([
            'title' => 'AI for Good Student Challenge',
            'category' => 'Programming',
            'tags' => ['Programming', 'AI'],
        ]);

        $this->get(route('opportunities.index'))
            ->assertOk()
            ->assertSee('AI for Good Student Challenge');

        $this->actingAs($user)
            ->postJson(route('opportunities.toggle-save', $opportunity))
            ->assertOk()
            ->assertJson(['saved' => true]);

        $this->assertTrue($user->fresh()->savedOpportunities()->whereKey($opportunity->id)->exists());
    }

    public function test_onboarding_stores_student_profile_for_recommendations(): void
    {
        $user = User::factory()->create([
            'grade' => null,
            'interests' => null,
            'subjects' => null,
            'goals' => null,
            'onboarded' => false,
        ]);

        $this->actingAs($user)
            ->post(route('onboarding.store'), [
                'grade' => 10,
                'interests' => ['Programming', 'STEM'],
                'subjects' => ['Computer Science', 'SAT'],
                'goals' => ['university', 'internships'],
                'other_goal' => 'Build a portfolio project',
            ])
            ->assertRedirect(route('dashboard'));

        $user->refresh();

        $this->assertSame(10, $user->grade);
        $this->assertSame(['Programming', 'STEM'], $user->interests);
        $this->assertSame(['Computer Science', 'SAT'], $user->subjects);
        $this->assertSame(['university', 'internships', 'Build a portfolio project'], $user->goals);
        $this->assertTrue($user->onboarded);
    }

    public function test_dashboard_shows_saved_items_enrollments_and_tag_recommendations(): void
    {
        $user = User::factory()->create([
            'interests' => ['Programming', 'STEM'],
            'subjects' => ['English'],
            'onboarded' => true,
        ]);

        $saved = Opportunity::factory()->create(['title' => 'Saved Hackathon']);
        $recommended = Opportunity::factory()->create([
            'title' => 'Recommended Programming Challenge',
            'tags' => ['Programming', 'AI'],
        ]);
        $course = Course::factory()->create([
            'title' => 'STEM Portfolio Course',
            'tags' => ['English'],
            'is_published' => true,
        ]);

        $user->savedOpportunities()->attach($saved);
        Enrollment::factory()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'progress' => 25,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saved Hackathon')
            ->assertSee('STEM Portfolio Course')
            ->assertSee('Recommended Programming Challenge');

        $this->assertNotNull($recommended->id);
    }

    public function test_opportunity_page_shows_fit_score_and_readiness_pipeline(): void
    {
        $user = User::factory()->create([
            'grade' => 10,
            'interests' => ['Programming', 'STEM'],
            'goals' => ['university'],
            'onboarded' => true,
        ]);
        $opportunity = Opportunity::factory()->create([
            'title' => 'AI for Good Student Challenge',
            'category' => 'Programming',
            'grade_min' => 10,
            'grade_max' => 11,
            'tags' => ['Programming', 'STEM', 'AI'],
            'deadline' => now()->addDays(21),
        ]);

        $this->actingAs($user)
            ->get(route('opportunities.show', $opportunity))
            ->assertOk()
            ->assertSee('Оценка совпадения Mentoria')
            ->assertSee('Готовность заявки')
            ->assertSee('Чеклист готовности')
            ->assertSee('AI: улучшить заявку');
    }

    public function test_course_page_links_learning_to_opportunity_readiness(): void
    {
        $user = User::factory()->create([
            'grade' => 10,
            'interests' => ['Programming', 'STEM'],
            'onboarded' => true,
        ]);
        $course = Course::factory()->create([
            'title' => 'Основы программирования',
            'tags' => ['Programming', 'STEM'],
            'is_published' => true,
        ]);
        Lesson::factory()->create([
            'course_id' => $course->id,
            'title' => 'Мини-проект',
            'order' => 1,
            'is_free' => true,
        ]);
        Opportunity::factory()->create([
            'title' => 'Smart Cities Hackathon',
            'category' => 'Programming',
            'tags' => ['Programming', 'STEM'],
            'deadline' => now()->addMonth(),
        ]);

        $this->actingAs($user)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Связь курса с возможностями')
            ->assertSee('Smart Cities Hackathon')
            ->assertSee('готовности');
    }

    public function test_course_enrollment_and_lesson_completion_update_progress(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['is_published' => true]);
        $firstLesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'title' => 'First lesson',
            'order' => 1,
        ]);
        Lesson::factory()->create([
            'course_id' => $course->id,
            'title' => 'Second lesson',
            'order' => 2,
        ]);

        $this->actingAs($user)
            ->post(route('courses.enroll', $course))
            ->assertRedirect(route('lessons.show', [$course, $firstLesson]));

        $this->actingAs($user)
            ->post(route('lessons.complete.scoped', [$course, $firstLesson]))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('enrollments', [
            'user_id' => $user->id,
            'course_id' => $course->id,
            'progress' => 50,
        ]);
    }

    public function test_quiz_ajax_submission_returns_feedback_and_saves_result(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['is_published' => true]);
        $lesson = Lesson::factory()->create([
            'course_id' => $course->id,
            'is_free' => true,
            'has_quiz' => true,
        ]);
        Quiz::factory()->create([
            'lesson_id' => $lesson->id,
            'questions' => [
                [
                    'question' => 'Best next step?',
                    'options' => ['Close it', 'Apply it'],
                    'correct_index' => 1,
                ],
                [
                    'question' => 'What keeps progress?',
                    'options' => ['Small steps', 'Monthly sprint'],
                    'correct_index' => 0,
                ],
            ],
        ]);

        $this->actingAs($user)
            ->postJson(route('lessons.quiz.submit', $lesson), [
                'answers' => [0 => 1, 1 => 1],
            ])
            ->assertOk()
            ->assertJsonPath('score', 1)
            ->assertJsonPath('total', 2)
            ->assertJsonPath('questions.0.is_correct', true)
            ->assertJsonPath('questions.1.correct_index', 0);

        $progress = LessonProgress::where('user_id', $user->id)
            ->where('lesson_id', $lesson->id)
            ->firstOrFail();

        $this->assertTrue($progress->completed);
        $this->assertSame(1, $progress->quiz_score);
        $this->assertSame(2, $progress->quiz_total);
        $this->assertSame(['0' => 1, '1' => 1], $progress->quiz_answers);
    }

    public function test_saved_deadlines_can_be_exported_to_calendar(): void
    {
        $user = User::factory()->create();
        $opportunity = Opportunity::factory()->create([
            'title' => 'Future Leaders Scholarship',
            'deadline' => now()->addMonth(),
        ]);

        $user->savedOpportunities()->attach($opportunity);

        $this->actingAs($user)
            ->get(route('calendar.saved'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertSee('BEGIN:VCALENDAR', false)
            ->assertSee('Future Leaders Scholarship', false)
            ->assertSee('BEGIN:VALARM', false);
    }

    public function test_student_can_submit_and_view_opportunity_application_status(): void
    {
        $user = User::factory()->create();
        $opportunity = Opportunity::factory()->create([
            'title' => 'Central Asian STEM Olympiad',
        ]);

        $this->actingAs($user)
            ->get(route('opportunities.apply', $opportunity))
            ->assertOk()
            ->assertSee('Central Asian STEM Olympiad');

        $this->actingAs($user)
            ->post(route('opportunities.apply.submit', $opportunity), [
                'motivation' => 'I want to join because this STEM olympiad matches my goals and I can show a strong project portfolio.',
                'experience' => 'I have completed school research projects and participated in a local science fair.',
                'portfolio_link' => 'https://example.com/portfolio',
                'contact_email' => 'student@example.com',
            ])
            ->assertRedirect(route('opportunities.show', $opportunity));

        $this->assertDatabaseHas('opportunity_applications', [
            'user_id' => $user->id,
            'opportunity_id' => $opportunity->id,
            'status' => 'submitted',
            'contact_email' => 'student@example.com',
        ]);

        $this->actingAs($user)
            ->get(route('opportunities.show', $opportunity))
            ->assertOk()
            ->assertSee(__('messages.application_status'));
    }

    public function test_course_reviews_support_stickers_and_admin_replies(): void
    {
        $student = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $course = Course::factory()->create([
            'title' => 'Hackathon Prep',
            'is_published' => true,
        ]);

        $this->actingAs($student)
            ->post(route('courses.reviews.store', $course), [
                'rating' => 5,
                'sticker' => 'rocket',
                'body' => 'Very practical course for hackathon preparation.',
            ])
            ->assertRedirect(route('courses.show', $course).'#reviews');

        $review = CommunityPost::where('type', 'course_review')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('courses.reviews.store', $course), [
                'parent_id' => $review->id,
                'body' => 'Thanks, we will add more examples.',
            ])
            ->assertRedirect(route('courses.show', $course).'#reviews');

        $this->actingAs($student)
            ->get(route('courses.show', $course))
            ->assertOk()
            ->assertSee('Отзывы о курсе')
            ->assertSee('Very practical course')
            ->assertSee('Ответ админа')
            ->assertSee('Thanks, we will add more examples');
    }

    public function test_opportunity_comments_support_stickers_and_admin_replies(): void
    {
        $student = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $opportunity = Opportunity::factory()->create([
            'title' => 'Smart City Challenge',
        ]);

        $this->actingAs($student)
            ->post(route('opportunities.comments.store', $opportunity), [
                'sticker' => 'lightbulb',
                'body' => 'Can I apply with a prototype only?',
            ])
            ->assertRedirect(route('opportunities.show', $opportunity).'#comments');

        $comment = CommunityPost::where('type', 'opportunity_comment')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('opportunities.comments.store', $opportunity), [
                'parent_id' => $comment->id,
                'body' => 'Yes, prototype plus a short explanation is enough.',
            ])
            ->assertRedirect(route('opportunities.show', $opportunity).'#comments');

        $this->actingAs($student)
            ->get(route('opportunities.show', $opportunity))
            ->assertOk()
            ->assertSee('Комментарии к возможности')
            ->assertSee('Can I apply with a prototype only?')
            ->assertSee('Ответ админа')
            ->assertSee('prototype plus a short explanation');
    }

    public function test_completed_course_certificate_can_be_viewed(): void
    {
        $user = User::factory()->create();
        $course = Course::factory()->create([
            'title' => 'Academic English',
            'is_published' => true,
        ]);

        Enrollment::factory()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'progress' => 100,
            'completed_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('courses.certificate', $course))
            ->assertOk()
            ->assertSee('Academic English')
            ->assertSee($user->name);
    }
}
