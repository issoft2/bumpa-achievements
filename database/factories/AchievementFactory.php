<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Achievement>
 */
class AchievementFactory extends Factory
{
    public function definition(): array
    {
        $name = 'Test Achievement '.fake()->unique()->numberBetween(1, 100000);

        return [
            'key' => Str::slug($name),
            'name' => $name,
            'group' => 'purchases',
            'threshold' => fake()->numberBetween(1, 100),
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
