<?php

namespace Database\Seeders;

use App\Models\PortalEntry;
use App\Support\PortalSection;
use Illuminate\Database\Seeder;

class PolicyDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $samples = [
            ['sample-training-admission', 'নমুনা: ভর্তি বিধিমালা', 'Sample: Admission Rules',
                'আবেদন জমা দেওয়ার আগে কোর্সের যোগ্যতা, সময়সীমা ও প্রয়োজনীয় নথি দেখে নিন। জমা দেওয়ার পর আবেদন নম্বরটি সংরক্ষণ করুন।',
                'Before submitting, check the course eligibility, deadline and required documents. Keep your application reference after submission.'],
            ['sample-class-attendance', 'নমুনা: শ্রেণিকক্ষে উপস্থিতি', 'Sample: Class Attendance',
                'নির্ধারিত সময়ে ক্লাসে উপস্থিত থাকুন। হাজিরায় ভুল দেখলে সংশ্লিষ্ট প্রশিক্ষককে জানান।',
                'Arrive at the scheduled time. If your attendance record is incorrect, contact the assigned trainer.'],
            ['sample-institute-conduct', 'নমুনা: প্রশিক্ষণকেন্দ্রের আচরণবিধি', 'Sample: Training Centre Conduct',
                'সহপাঠী ও কর্মীদের প্রতি সম্মান দেখান। প্রশিক্ষণের যন্ত্রপাতি ব্যবহার ও ফেরত দেওয়ার সময় প্রশিক্ষকের নির্দেশনা অনুসরণ করুন।',
                'Treat learners and staff with respect. Follow your trainer’s instructions when using and returning equipment.'],
        ];

        foreach ($samples as $position => [$slug, $titleBn, $titleEn, $bodyBn, $bodyEn]) {
            PortalEntry::firstOrCreate(['kind' => PortalSection::Policies, 'slug' => $slug], [
                'title_bn' => $titleBn,
                'title_en' => $titleEn,
                'body_bn' => $bodyBn,
                'body_en' => $bodyEn,
                'position' => $position,
                'published_at' => now(),
            ]);
        }
    }
}
