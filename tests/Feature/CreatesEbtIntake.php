<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Support\EbtDrafts;
use Illuminate\Support\Facades\DB;

trait CreatesEbtIntake
{
    /** @return array{student:User, branch:int, course:int, session:int, offering:int, version:int, district:int, upazila:int} */
    private function intake(array $documents = [], array $stipends = [], array $fields = [], ?string $reference = '2026-11-30'): array
    {
        $this->seed();
        $district = DB::table('districts')->insertGetId(['code' => 'ebt-district', 'name_bn' => 'নমুনা জেলা', 'name_en' => 'Sample District']);
        $upazila = DB::table('upazilas')->insertGetId([
            'district_id' => $district, 'code' => 'ebt-upazila', 'name_bn' => 'নমুনা উপজেলা', 'name_en' => 'Sample Upazila',
        ]);
        $branch = DB::table('branches')->insertGetId([
            'code' => 'ebt-branch', 'name_bn' => 'নমুনা শাখা', 'name_en' => 'Sample Branch', 'is_active' => true, 'upazila_id' => $upazila,
        ]);
        $course = DB::table('courses')->insertGetId(['code' => 'ebt-training', 'title_bn' => 'নমুনা কোর্স', 'title_en' => 'Sample course', 'is_active' => true]);
        $session = DB::table('admission_sessions')->insertGetId([
            'code' => 'ebt-intake', 'title_bn' => 'নমুনা ভর্তি সেশন', 'title_en' => 'Sample admission session', 'published_at' => now()->subDay(),
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDay(), 'age_reference_date' => $reference,
        ]);
        $offering = DB::table('admission_offerings')->insertGetId([
            'admission_session_id' => $session, 'branch_id' => $branch, 'course_id' => $course, 'capacity' => 20,
            'fee_minor' => 89550, 'stipend_rules' => json_encode($stipends, JSON_THROW_ON_ERROR), 'is_active' => true,
        ]);
        $version = DB::table('admission_form_versions')->insertGetId([
            'admission_session_id' => $session, 'version' => 1, 'published_at' => now()->subDay(),
            'declaration_bn' => 'পরীক্ষার অঙ্গীকারনামা।', 'declaration_en' => 'Test declaration for this version.',
            'document_rules' => json_encode($documents + ['identity_document' => 'nid', 'education_document' => false], JSON_THROW_ON_ERROR),
            'field_rules' => json_encode($fields, JSON_THROW_ON_ERROR),
        ]);
        $student = $this->ebtStudent($branch);
        $this->actingAs($student, 'web')->withSession([
            'web_auth_version' => $student->auth_version,
            'admission_selection' => ['owner_id' => $student->id, 'branch_id' => $branch, 'course_id' => $course,
                'offering_id' => $offering, 'session_id' => $session, 'batch_id' => null, 'form_version_id' => $version],
        ]);

        return compact('student', 'branch', 'course', 'session', 'offering', 'version', 'district', 'upazila');
    }

    private function ebtStudent(int $branch): User
    {
        $student = User::factory()->create(['primary_branch_id' => $branch, 'mobile' => fake()->numerify('017########')])->refresh();
        DB::table('role_user')->insert(['user_id' => $student->id, 'role_id' => DB::table('roles')->where('code', 'student')->value('id')]);

        return $student;
    }

    private function openDraft(): Application
    {
        $this->post(route('account.ebt.start'))->assertRedirect();

        return Application::query()->latest('id')->firstOrFail();
    }

    /** @return array<string,mixed> */
    private function formData(int $district, int $upazila): array
    {
        $address = ['village_bn' => 'নমুনা গ্রাম', 'village_en' => 'Sample Village', 'post_office_bn' => 'নমুনা ডাকঘর',
            'post_office_en' => 'Sample Post', 'district_id' => $district, 'upazila_id' => $upazila];

        return [
            'applicant_bn' => 'আবেদনকারীর নাম', 'applicant_en' => "Md. Samir O'Neil",
            'father_bn' => 'পিতার নাম', 'father_en' => 'Rahim Khan', 'mother_bn' => 'মাতার নাম', 'mother_en' => 'Rina Khan',
            'identity_type' => 'nid', 'identity_number' => '০০১২৩৪৫৬৭৮৯', 'email' => 'form-test@example.test',
            'mobile' => '+৮৮০১৭৮৮৭৭৬৬৫৫', 'blood_group' => 'AB+', 'birth_date' => '2000-12-01',
            'nationality' => 'Bangladeshi', 'religion' => 'Optional sample', 'gender' => 'third_gender', 'disability' => '0', 'overseas_work' => '0',
            'qualification' => 'HSC', 'passing_year' => '২০২২', 'education_session' => '২০২০-২০২২',
            'present' => $address, 'permanent' => array_replace($address, ['village_en' => 'Permanent Village']),
        ];
    }

    /** @param array<string,mixed> $fields @return array<string,mixed> */
    private function requestData(Application $draft, array $fields, string $intent = 'save'): array
    {
        return ['intent' => $intent, 'revision' => app(EbtDrafts::class)->revision($draft->refresh()), 'fields' => $fields];
    }
}
