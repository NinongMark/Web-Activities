<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Book>
 */
class BookFactory extends Factory
{
    protected static ?array $categoryIds = null;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Load category IDs once and cache them
        if (self::$categoryIds === null) {
            self::$categoryIds = Category::pluck('id')->all();
        }

        return [
            'category_id' => fake()->randomElement(self::$categoryIds),
            'title' => fake()->sentence(3),
            'author' => fake()->name(),
            'isbn' => fake()->unique()->isbn13(),
            'price' => fake()->randomFloat(2, 9.99, 99.99),
            'stock_quantity' => fake()->numberBetween(0, 100),
            'description' => fake()->paragraphs(3, true),
            'cover_image' => null,
            'published_at' => fake()->dateTimeBetween('-10 years', 'now'),
            'is_active' => fake()->boolean(85),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}