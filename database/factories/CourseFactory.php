<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Course>
 */
class CourseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $level = fake()->randomElement(['Beginner', 'Intermediate', 'Advanced']);

        return [
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'level' => $level,
            'image_path' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=1200&q=80',
            'tags' => fake()->randomElements(['Programming', 'Science', 'English/IELTS', 'SAT-prep', 'STEM'], 2),
        ];
    }
}
