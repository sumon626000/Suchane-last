<?php

namespace Database\Factories;

use App\Models\PortalMenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortalMenuItem>
 */
class PortalMenuItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(3),
            'label_bn' => 'পরীক্ষামূলক মেনু',
            'label_en' => fake()->words(2, true),
            'destination' => '/notices',
            'is_visible' => true,
        ];
    }
}
