<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HomeFeatureSeeder extends Seeder
{
    public function run(): void
    {
        $cards = [
            ['about-us', 'আমাদের সম্পর্কে', 'About Us', [
                ['গভর্নিং বোর্ড', 'Governing Board', '/management'],
                ['কার্যনির্বাহী কমিটি', 'Executive Committee', '/management'],
                ['কর্মকর্তাবৃন্দ', 'Officers', '/management'],
                ['সংশ্লিষ্ট প্রতিষ্ঠান', 'Related Institutions', '/partners'],
            ]],
            ['office-orders', 'অফিস আদেশ', 'Office Orders', [
                ['অফিস আদেশ ও কার্যবিবরণী', 'Office Orders and Minutes', '/notices'],
                ['বিদেশ ভ্রমণ আদেশ ও এনওসি', 'Travel Orders and NOC', null],
            ]],
            ['integrity-strategy', 'জাতীয় শুদ্ধাচার কৌশল', 'National Integrity Strategy', [
                ['শুদ্ধাচার কৌশল কর্মপরিকল্পনা', 'Integrity Action Plan', null],
                ['ফোকাল পয়েন্ট ও বিকল্প কর্মকর্তা', 'Focal Point and Alternate Officer', null],
                ['পরিবীক্ষণ ও মূল্যায়ন প্রতিবেদন', 'Monitoring and Evaluation Reports', null],
                ['আইন, বিধি ও নির্দেশিকা', 'Laws, Rules and Guidelines', '/policies'],
            ]],
            ['citizen-charter', 'সেবা প্রদান প্রতিশ্রুতি (সিটিজেনস চার্টার)', 'Citizen Charter', [
                ['সেবা প্রদান প্রতিশ্রুতি', 'Citizen Charter', '/citizens-charter'],
                ['ফোকাল পয়েন্ট ও পরিবীক্ষণ কমিটি', 'Focal Point and Monitoring Committee', null],
                ['পরিবীক্ষণ ও মূল্যায়ন প্রতিবেদন', 'Monitoring and Evaluation Reports', null],
                ['আইন, বিধি ও পরিপত্র', 'Rules and Circulars', '/policies'],
            ]],
            ['annual-performance', 'বার্ষিক কর্মসম্পাদন চুক্তি', 'Annual Performance Agreement', [
                ['নির্দেশিকা, পরিপত্র ও এপিএ টিম', 'Guidelines, Circulars and APA Team', null],
                ['চুক্তিসমূহ', 'Agreements', null],
                ['পরিবীক্ষণ ও মূল্যায়ন প্রতিবেদন', 'Monitoring and Evaluation Reports', null],
                ['এপিএ সফটওয়্যার', 'APA Software', null],
            ]],
            ['grievance-redress', 'অভিযোগ প্রতিকার ব্যবস্থাপনা', 'Grievance Redress System', [
                ['অভিযোগ নিষ্পত্তি ও আপিল কর্মকর্তা', 'Grievance and Appeal Officers', null],
                ['পরিবীক্ষণ ও মূল্যায়ন প্রতিবেদন', 'Monitoring and Evaluation Reports', null],
                ['অভিযোগ দাখিল', 'Submit a Grievance', '/contact#support-form'],
                ['আইন, বিধি ও নীতিমালা', 'Laws, Rules and Policies', '/policies'],
            ]],
        ];

        $publishedAt = now();
        foreach ($cards as $position => [$slug, $titleBn, $titleEn, $links]) {
            DB::table('portal_entries')->insertOrIgnore([
                'kind' => 'home-features',
                'slug' => $slug,
                'title_bn' => $titleBn,
                'title_en' => $titleEn,
                'details' => json_encode(['links' => array_map(
                    fn (array $link): array => ['label_bn' => $link[0], 'label_en' => $link[1], 'url' => $link[2]],
                    $links,
                )], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'position' => $position,
                'published_at' => $publishedAt,
                'created_at' => $publishedAt,
                'updated_at' => $publishedAt,
            ]);
        }
    }
}
