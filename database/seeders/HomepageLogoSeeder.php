<?php

namespace Database\Seeders;

use App\Models\PortalEntry;
use App\Support\PortalSection;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class HomepageLogoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $logos = [
            ['suchana', __('landing.suchana_logo', [], 'bn'), __('landing.suchana_logo', [], 'en'), 'logo-suchana.jpg'],
            ['sfdb', __('landing.sfdb_logo', [], 'bn'), __('landing.sfdb_logo', [], 'en'), 'logo-sfdb.jpg'],
            ['demo-skills-lab', 'ডেমো স্কিলস ল্যাব', 'Demo Skills Lab', null],
            ['demo-career-hub', 'ডেমো ক্যারিয়ার হাব', 'Demo Career Hub', null],
        ];

        DB::transaction(function () use ($logos): void {
            foreach ($logos as $position => [$slug, $titleBn, $titleEn, $image]) {
                $entry = PortalEntry::firstOrCreate(['kind' => PortalSection::HomepageLogo, 'slug' => $slug], [
                    'title_bn' => $titleBn,
                    'title_en' => $titleEn,
                    'position' => $position,
                    'published_at' => now(),
                ]);
                if (! $entry->wasRecentlyCreated || $image === null) {
                    continue;
                }

                $key = 'homepage-logos/'.$slug.'.jpg';
                Storage::disk('portal_media')->put($key, File::get(public_path('images/'.$image)));
                $entry->assets()->create([
                    'storage_key' => $key,
                    'media_type' => 'image/jpeg',
                    'alt_bn' => $titleBn,
                    'alt_en' => $titleEn,
                ]);
            }
        });
    }
}
