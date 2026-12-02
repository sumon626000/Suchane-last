<?php

namespace Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EbtApplicationTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_opening_a_verified_selection_twice_resumes_the_same_bilingual_draft(): void
    {
        $this->intake();
        $draft = $this->openDraft();
        $this->post(route('account.ebt.start'))->assertRedirectToRoute('account.ebt.edit', $draft->id);
        $this->assertDatabaseCount('applications', 1);
        $this->get(route('account.ebt.edit', $draft->id))->assertOk()
            ->assertSeeText('EBT কোর্সে ভর্তি আবেদন')->assertSeeText('আপনার কি কোনো প্রতিবন্ধকতা রয়েছে?')
            ->assertSee('fields[permanent][village_en]')->assertSee('300')->assertSee('80');
        $this->withSession(['preferred_language' => 'en'])->get(route('account.ebt.edit', $draft->id))->assertOk()
            ->assertSeeText('EBT Course Admission Application')->assertSeeText('Documents to provide in person')
            ->assertSeeText('Test declaration for this version.')->assertSeeText('Third gender');
        $this->get(route('account.ebt.index'))->assertOk()->assertSee(route('account.ebt.edit', $draft->id));
    }

    public function test_bilingual_fields_are_saved_with_calculated_age_and_encrypted_sensitive_values(): void
    {
        $intake = $this->intake(stipends: ['third_gender' => 15000]);
        $draft = $this->openDraft();
        $data = $this->formData($intake['district'], $intake['upazila']) + [
            'bank_name' => 'Example Bank name', 'bank_account' => '০০০৬১২৩', 'bank_branch' => 'Example bank branch',
        ];
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data))
            ->assertOk()->assertJsonPath('age', 25)->assertJsonPath('ready', false);

        $saved = $draft->refresh()->encrypted_form_data;
        $this->assertSame("MD. SAMIR O'NEIL", $saved['applicant_en']);
        $this->assertSame('RAHIM KHAN', $saved['father_en']);
        $this->assertSame('RINA KHAN', $saved['mother_en']);
        $this->assertSame('00123456789', $saved['identity_number']);
        $this->assertSame('01788776655', $saved['mobile']);
        $this->assertSame('0006123', $saved['bank_account']);
        $this->assertFalse($saved['disability']);
        $this->assertSame('third_gender', $saved['gender']);
        $this->assertSame('2020-2022', $saved['education_session']);
        $this->assertSame('Permanent Village', $saved['permanent']['village_en']);
        $this->assertSame('Sample Upazila', $saved['geography']['present']['upazila_en']);
        $this->assertSame(89550, $draft->fee_minor);
        $this->assertStringNotContainsString('00123456789', $draft->getRawOriginal('encrypted_form_data'));
        $this->assertStringNotContainsString('Example Bank name', $draft->getRawOriginal('encrypted_form_data'));
        $this->assertArrayNotHasKey('encrypted_form_data', $draft->toArray());
    }

    public function test_save_accepts_each_gender_and_both_disability_answers_and_only_collects_applicable_bank_fields(): void
    {
        $this->intake(stipends: ['female' => 20000, 'third_gender' => 0]);
        $draft = $this->openDraft();
        foreach (['male' => '0', 'female' => '1', 'third_gender' => '0'] as $gender => $disability) {
            $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, [
                'gender' => $gender, 'disability' => $disability,
                'bank_name' => 'Example Bank', 'bank_account' => '000512', 'bank_branch' => 'Example branch',
            ]))->assertOk();
            $saved = $draft->refresh()->encrypted_form_data;
            $this->assertSame($gender, $saved['gender']);
            $this->assertSame($disability === '1', $saved['disability']);
            $this->assertSame($gender === 'female', isset($saved['bank_account']));
        }
    }

    public function test_wrong_geography_future_year_and_ineligible_age_produce_field_errors(): void
    {
        $intake = $this->intake(fields: ['min_age' => 26, 'max_age' => 55]);
        $draft = $this->openDraft();
        $remote = DB::table('districts')->insertGetId(['code' => 'different', 'name_bn' => 'ভিন্ন জেলা', 'name_en' => 'Different District']);
        $data = $this->formData($intake['district'], $intake['upazila']);
        $invalid = array_replace_recursive($data, ['present' => ['district_id' => $remote]]);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $invalid))
            ->assertUnprocessable()->assertJsonValidationErrors('present.upazila_id');
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, [
            'passing_year' => now()->addYear()->year, 'birth_date' => '2001-02-29',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['passing_year', 'birth_date']);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review') + ['consent' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('birth_date');
        $this->assertNull($draft->refresh()->consented_at);
    }

    public function test_review_requires_files_and_explicit_consent_and_leaves_a_draft(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        $data = $this->formData($intake['district'], $intake['upazila']);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review'))
            ->assertUnprocessable()->assertJsonValidationErrors('consent');
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review') + ['consent' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors(['documents.photo', 'documents.signature', 'documents.nid']);

        foreach (['photo' => [300, 300], 'signature' => [100, 80], 'nid' => [400, 250]] as $kind => [$width, $height]) {
            $this->postJson(route('account.ebt.documents.store', [$draft->id, $kind]), ['file' => UploadedFile::fake()->image('test.png', $width, $height)])->assertCreated();
        }
        $nid = DB::table('application_documents')->where('application_id', $draft->id)->where('kind', 'nid')->sole();
        $storage = Storage::disk('admission_documents');
        $validNid = $storage->get($nid->storage_key);
        $storage->put($nid->storage_key, 'Unreadable example file');
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review') + ['consent' => '1'])
            ->assertUnprocessable()->assertJsonValidationErrors('documents.nid');
        $this->get(route('account.ebt.documents.show', [$draft->id, $nid->id]))->assertNotFound();
        $storage->put($nid->storage_key, $validNid);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review') + ['consent' => '1'])
            ->assertOk()->assertJsonPath('redirect', route('account.ebt.preview', $draft->id))->assertJsonPath('ready', true);
        $draft->refresh();
        $this->assertNotNull($draft->consented_at);
        $this->assertSame($intake['version'], $draft->admission_form_version_id);
        $this->assertSame('draft', $draft->status);
        $this->assertNull($draft->submitted_at);
        $this->assertNull($draft->tracking_number);
        $this->withSession(['preferred_language' => 'en'])->get(route('account.ebt.preview', $draft->id))->assertOk()
            ->assertSeeText('Consent recorded')->assertSeeText('Test declaration for this version.')->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson(route('account.ebt.documents.store', [$draft->id, 'signature']), ['file' => UploadedFile::fake()->image('replacement.png', 100, 80)])->assertCreated();
        $this->assertNull($draft->refresh()->consented_at);
    }

    public function test_a_new_policy_and_a_stale_tab_cannot_overwrite_saved_draft_data(): void
    {
        $intake = $this->intake();
        $draft = $this->openDraft();
        $stale = $this->requestData($draft, ['nationality' => 'Stale value']);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, ['nationality' => 'Current value']))->assertOk();
        $this->putJson(route('account.ebt.update', $draft->id), $stale)->assertUnprocessable()->assertJsonValidationErrors('revision');
        DB::table('admission_form_versions')->insert([
            'admission_session_id' => $intake['session'], 'version' => 2,
            'declaration_bn' => 'নতুন ঘোষণাপত্র', 'declaration_en' => 'Later policy', 'document_rules' => '{}', 'published_at' => now(),
        ]);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, ['nationality' => 'Updated value']))
            ->assertUnprocessable()->assertJsonValidationErrors('application');
        $this->withSession(['preferred_language' => 'en'])->get(route('account.ebt.preview', $draft->id))->assertOk()
            ->assertSeeText('Current value')->assertSeeText('Test declaration for this version.')->assertDontSeeText('Later policy');
        $this->assertSame($intake['version'], $draft->refresh()->admission_form_version_id);
    }

    public function test_other_students_cannot_read_or_update_a_draft(): void
    {
        $intake = $this->intake();
        $draft = $this->openDraft();
        $other = $this->ebtStudent($intake['branch']);
        $this->actingAs($other, 'web')->withSession(['web_auth_version' => $other->auth_version]);

        $this->get(route('account.ebt.edit', $draft->id))->assertNotFound();
        $this->get(route('account.ebt.preview', $draft->id))->assertNotFound();
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, ['nationality' => 'Wrong owner']))->assertNotFound();
        $this->assertDatabaseCount('applications', 1);
    }

    public function test_age_reference_preserves_a_leap_day_birthday_boundary(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-02-28 12:00:00', 'Asia/Dhaka'));
        $this->intake(reference: '2026-02-28');
        $draft = $this->openDraft();
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, ['birth_date' => '2008-02-29']))
            ->assertOk()->assertJsonPath('age', 17);
    }
}
