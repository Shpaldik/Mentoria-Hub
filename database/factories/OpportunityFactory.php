<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Opportunity>
 */
class OpportunityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $categories = ['Business', 'STEM', 'Social Impact', 'Finance', 'Programming', 'Science'];
        $category = fake()->randomElement($categories);

        return [
            'title' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'image_path' => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=1200&q=80',
            'category' => $category,
            'format' => fake()->randomElement(['online', 'offline', 'hybrid']),
            'grade_min' => fake()->numberBetween(8, 10),
            'grade_max' => 11,
            'deadline' => fake()->dateTimeBetween('+2 weeks', '+6 months'),
            'requirements' => fake()->paragraph(),
            'apply_link' => 'https://example.com/apply',
            'tags' => [$category, fake()->randomElement(['English/IELTS', 'SAT-prep', 'Leadership', 'Research'])],
        ];
    }
}
