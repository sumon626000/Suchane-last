<?php

namespace Database\Factories;

use App\Models\PortalAsset;
use App\Models\PortalEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PortalAsset>
 */
class PortalAssetFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'portal_entry_id' => PortalEntry::factory(),
            'storage_key' => 'items/'.fake()->uuid().'.png',
            'media_type' => 'image/png',
            'alt_bn' => 'পরীক্ষামূলক ছবি',
            'alt_en' => 'Sample picture',
        ];
    }
}
