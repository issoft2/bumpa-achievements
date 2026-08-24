<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Badge>
 */
class BadgeFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Test Badge '.fake()->unique()->numberBetween(1, 100000);

        return [
            'key' => Str::slug($name),
            'name' => $name,
            'required_achievement_count' => fake()->numberBetween(1, 20),
            'sort_order' => fake()->numberBetween(1, 20),
        ];
    }
}
