<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoAdmissionSessionsSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! ($this->command?->option('force') ?? false)) {
            throw new RuntimeException('Explicit --force is required to publish demo admission sessions outside local testing.');
        }
        $course = DB::table('courses')->where('code', 'demo-driving')->where('is_active', true)->first();
        $branch = DB::table('branches')->where('code', 'like', 'demo-%')->where('is_active', true)->orderBy('id')->first();
        if (! $course || ! $branch) {
            throw new RuntimeException('An active demo-driving course and demo branch are required. Add these demo catalogue records first.');
        }
        DB::transaction(function () use ($course, $branch): void {
            foreach ([1, 2, 3] as $number) {
                $code = 'demo-driving-session-'.$number;
                if (DB::table('admission_sessions')->where('code', $code)->exists()) {
                    continue;
                }
                $session = DB::table('admission_sessions')->insertGetId([
                    'code' => $code, 'title_bn' => 'ডেমো ড্রাইভিং ভর্তি সেশন '.$number,
                    'title_en' => 'Demo Driving Admission Session '.$number,
                    'opens_at' => now()->subDay(), 'closes_at' => now()->addMonths($number),
                    'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('admission_offerings')->insert([
                    'admission_session_id' => $session, 'branch_id' => $branch->id, 'course_id' => $course->id,
                    'capacity' => 20, 'fee_minor' => 0, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
                ]);
                DB::table('admission_form_versions')->insert([
                    'admission_session_id' => $session, 'version' => 1,
                    'declaration_bn' => 'এটি ডেমো আবেদন। প্রশিক্ষণ প্রতিষ্ঠানের অনুমোদিত ঘোষণা দিয়ে বাস্তব ভর্তি চালু করুন।',
                    'declaration_en' => 'This is a demo application. Use the institute-approved declaration for real admissions.',
                    'document_rules' => json_encode(['identity_document' => 'nid', 'education_document' => false], JSON_THROW_ON_ERROR),
                    'field_rules' => '{}', 'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }
}
