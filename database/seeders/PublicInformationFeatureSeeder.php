<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PublicInformationFeatureSeeder extends Seeder
{
    public function run(): void
    {
        $cards = [
            ['right-to-information', 'তথ্য অধিকার', 'Right to Information', [
                ['তথ্য প্রদানকারী কর্মকর্তা', 'Information officers', '/information-officers'],
                ['আবেদন ও আপিল ফরম', 'Request and appeal forms', '/information-forms'],
                ['আইন/বিধি/নীতিমালা/পরিপত্র/নির্দেশিকা/প্রজ্ঞাপন', 'Laws, policies, circulars and guidance', '/information-rights'],
            ]],
            ['laws-and-policies', 'আইন ও নীতিমালা', 'Laws and Policies', [
                ['আইন', 'Laws', '/laws'],
                ['বিধি/প্রবিধান', 'Rules and regulations', '/regulations'],
                ['নীতিমালা', 'Policies', '/policies'],
                ['সকল আইন/বিধি/নীতিমালা/গাইডলাইন/ফরম', 'All laws, rules, policies, guidelines and forms', '/downloads'],
            ]],
        ];
        foreach ($cards as $position => [$slug, $bn, $en, $links]) {
            DB::table('portal_entries')->insertOrIgnore([
                'kind' => 'home-features', 'slug' => $slug, 'title_bn' => $bn, 'title_en' => $en,
                'details' => json_encode(['links' => array_map(fn ($link) => [
                    'label_bn' => $link[0], 'label_en' => $link[1], 'url' => $link[2],
                ], $links)], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'position' => 6 + $position, 'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
