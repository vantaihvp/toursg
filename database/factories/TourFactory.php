<?php

namespace Database\Factories;

use App\Models\Tour;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Tour>
 */
class TourFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->city().' Discovery Tour';
        $adultVnd = fake()->numberBetween(1, 20) * 500_000;
        $childVnd = (int) floor($adultVnd * 0.6);

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(12),
            'price' => $adultVnd, // legacy display column = adult VND
            'price_adult_vnd' => $adultVnd,
            'price_child_vnd' => $childVnd,
            'price_adult_usd' => (int) max(1, round($adultVnd / 24000)),
            'price_child_usd' => (int) max(1, round($childVnd / 24000)),
            'duration_days' => fake()->numberBetween(1, 7),
        ];
    }
}
