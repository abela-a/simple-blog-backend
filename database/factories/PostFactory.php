<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Post>
 */
class PostFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->sentence(4);
        $content = fake()->paragraphs(5, true);

        return [
            'slug' => fake()->unique()->slug(),
            'title' => $title,
            'content' => $content,
            'excerpt' => fake()->text(150),
            'tags' => fake()->randomElements(['laravel', 'php', 'javascript', 'vue', 'react', 'backend', 'frontend', 'api'], fake()->numberBetween(1, 4)),
            'category_code' => fake()->randomElement(['tech', 'news', 'tutorial', 'review', 'opinion']),
            'user_id' => \App\Models\User::factory(),
            'is_published' => fake()->boolean(70),
            'published_at' => fake()->optional(0.7)->dateTimeBetween('-1 year', 'now'),
            'featured_image' => fake()->optional(0.5)->imageUrl(800, 600, 'posts'),
            'meta_title' => $title,
            'meta_description' => fake()->text(160),
            'meta_keywords' => fake()->words(5),
            'reading_time' => fake()->numberBetween(1, 15),
            'status' => fake()->randomElement(['draft', 'published', 'archived']),
        ];
    }

    public function published()
    {
        return $this->state([
            'is_published' => true,
            'status' => 'published',
            'published_at' => fake()->dateTimeBetween('-1 year', 'now'),
        ]);
    }

    public function draft()
    {
        return $this->state([
            'is_published' => false,
            'status' => 'draft',
            'published_at' => null,
        ]);
    }
}
