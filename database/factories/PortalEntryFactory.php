<?php

namespace Database\Factories;

use App\Models\PortalEntry;
use App\Support\PortalSection;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortalEntry>
 */
class PortalEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'kind' => PortalSection::Notices,
            'slug' => fake()->unique()->slug(3),
            'title_bn' => 'পরীক্ষামূলক নোটিশ',
            'title_en' => fake()->sentence(3),
        ];
    }

    public function published(): static
    {
        return $this->state(['published_at' => now()->subMinute()]);
    }
}
