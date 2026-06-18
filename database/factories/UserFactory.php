<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => 'student',
            'grade' => fake()->numberBetween(8, 11),
            'interests' => fake()->randomElements(['Business', 'STEM', 'Programming', 'Science', 'Social Impact', 'Finance', 'English/IELTS', 'SAT-prep'], 3),
            'subjects' => fake()->randomElements(['Mathematics', 'English', 'Physics', 'Biology', 'Economics', 'Computer Science', 'SAT', 'IELTS', 'University Admissions'], 3),
            'goals' => fake()->randomElements(['university', 'olympiads', 'internships'], 2),
            'onboarded' => true,
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
