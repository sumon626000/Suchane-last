<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Database\Seeders\DemoAdmissionSessionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdmissionCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_can_publish_a_scoped_session_and_keep_immutable_versions(): void
    {
        $this->freezeTime();
        $this->seed();
        $this->asVerifiedOffice($this->account('admin'));
        $branch = $this->branch('sylhet');
        $course = $this->course('technical');
        $dates = $this->sessionDates('first-intake');
        $this->get(route('catalogue.sessions.create'))->assertOk();
        $this->postJson(route('catalogue.sessions.store'), array_replace($dates, ['closes_at' => $dates['opens_at']]))
            ->assertUnprocessable()->assertJsonValidationErrors('closes_at');
        $this->post(route('catalogue.sessions.store'), $dates)->assertRedirect();
        $session = DB::table('admission_sessions')->sole();
        $this->assertSame(now()->subHour()->startOfMinute()->toDateTimeString(), $session->opens_at);
        $this->postJson(route('catalogue.sessions.publication', $session->id), ['publication' => 'publish'])
            ->assertUnprocessable()->assertJsonValidationErrors('publication');
        $this->post(route('catalogue.offerings.store', $session->id), [
            'branch_id' => $branch, 'course_id' => $course, 'capacity' => '২০', 'fee' => '১২৫০.৫০',
            'stipend_female' => '৩০০', 'stipend_third_gender' => '০', 'is_active' => true,
        ])->assertRedirect();

        $versionOne = $this->draftVersion($session->id, 'First declaration');
        $this->post(route('catalogue.versions.publish', [$session->id, $versionOne]))->assertRedirect();
        $this->post(route('catalogue.sessions.publication', $session->id), ['publication' => 'publish'])->assertRedirect();
        $this->withSession(['preferred_language' => 'en'])->get(route('courses.show', 'technical'))
            ->assertOk()->assertSeeText('BDT 1,250.50')->assertSeeText('BDT 300.00')->assertSeeText('Available seats')->assertSeeText('Minimum age');

        $second = $this->draftVersion($session->id, 'Second declaration');
        $third = $this->draftVersion($session->id, 'Third declaration');
        $this->post(route('catalogue.versions.publish', [$session->id, $third]))->assertRedirect();
        $this->postJson(route('catalogue.versions.publish', [$session->id, $second]))->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->get(route('catalogue.sessions.show', $session->id))->assertOk()->assertSeeText('First declaration')->assertSeeText('Third declaration');
        $this->putJson(route('catalogue.sessions.update', $session->id), array_replace($dates, ['age_reference_date' => '2020-01-01']))
            ->assertUnprocessable()->assertJsonValidationErrors('age_reference_date');
        $rules = json_decode(DB::table('admission_form_versions')->where('id', $versionOne)->value('document_rules'), true);
        $this->assertSame(['required' => true, 'width_px' => 300, 'height_px' => 300], $rules['photo']);
        $this->assertSame(['required' => true, 'width_px' => 100, 'height_px' => 80], $rules['signature']);
        $this->assertDatabaseHas('admission_form_versions', ['id' => $versionOne, 'version' => 1, 'declaration_en' => 'First declaration']);
        $this->post(route('catalogue.sessions.publication', $session->id), ['publication' => 'archive'])->assertRedirect();
        $this->get(route('courses.show', 'technical'))->assertOk()->assertDontSeeText('BDT 1,250.50');
    }

    public function test_office_validates_offering_identity_capacity_and_trainer_branch(): void
    {
        $this->seed();
        $this->asVerifiedOffice($this->account('admin'));
        $branch = $this->branch('first');
        $otherBranch = $this->branch('second');
        $course = $this->course('test-course');
        $session = $this->createSession('intake');
        $otherSession = $this->createSession('different-intake');
        $offering = $this->offering($session, $branch, $course);
        $trainer = $this->account('trainer', $branch);
        $otherTrainer = $this->account('trainer', $otherBranch);
        $batch = ['code' => 'morning', 'title_bn' => 'সকাল', 'title_en' => 'Morning batch', 'capacity' => 12, 'is_active' => true];

        $this->postJson(route('catalogue.offerings.store', $session), [
            'branch_id' => $branch, 'course_id' => $course, 'capacity' => 20, 'fee' => '50', 'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('course_id');
        $this->get(route('catalogue.offerings.show', [$otherSession, $offering]))->assertNotFound();
        $this->postJson(route('catalogue.batches.store', [$session, $offering]), $batch + ['trainer_id' => $otherTrainer->id])
            ->assertUnprocessable()->assertJsonValidationErrors('trainer_id');
        $this->post(route('catalogue.batches.store', [$session, $offering]), $batch + ['trainer_id' => $trainer->id])->assertRedirect();
        $this->get(route('catalogue.offerings.show', [$session, $offering]))->assertOk()->assertSeeText($trainer->name);
        $this->postJson(route('catalogue.batches.store', [$session, $offering]), array_replace($batch, ['code' => 'evening', 'capacity' => 9]))
            ->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $this->putJson(route('catalogue.offerings.update', [$session, $offering]), [
            'capacity' => 10, 'fee' => '50', 'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('capacity');
        $this->putJson(route('catalogue.offerings.update', [$session, $offering]), [
            'capacity' => 20, 'fee' => '50', 'is_active' => true, 'branch_id' => $otherBranch,
        ])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
    }

    public function test_registered_student_can_select_an_eligible_batch_and_history_survives_branch_deactivation(): void
    {
        $this->seed();
        $this->freezeTime();
        $admin = $this->account('admin');
        $this->asVerifiedOffice($admin);
        $district = DB::table('districts')->insertGetId(['code' => 'district', 'name_bn' => 'নমুনা জেলা', 'name_en' => 'Sample district']);
        $upazila = DB::table('upazilas')->insertGetId([
            'district_id' => $district, 'code' => 'upazila', 'name_bn' => 'নমুনা উপজেলা', 'name_en' => 'Sample upazila',
        ]);
        $branchData = ['code' => 'enrolled-branch', 'name_bn' => 'খোলা শাখা', 'name_en' => 'Open test branch', 'position' => 0,
            'district_id' => $district, 'upazila_id' => $upazila, 'is_active' => true];
        $this->post(route('catalogue.directory.store', 'branches'), $branchData)->assertRedirect();
        $branch = DB::table('branches')->sole()->id;
        $course = $this->course('sample-course');
        $session = $this->createSession('selection-test');
        $offering = $this->offering($session, $branch, $course);
        $batch = $this->batch($offering, 'active-batch');
        $otherSession = $this->createSession('other-session');
        $otherOffering = $this->offering($otherSession, $branch, $course);
        $otherBatch = $this->batch($otherOffering, 'different-batch');
        $version = $this->draftVersion($session, 'Test declaration');
        $this->post(route('catalogue.versions.publish', [$session, $version]))->assertRedirect();
        $this->post(route('catalogue.sessions.publication', $session), ['publication' => 'publish'])->assertRedirect();
        $this->post(route('register.store'), [
            'name' => 'Sample student', 'email' => 'catalogue-student@example.test', 'username' => 'catalogue-student', 'mobile' => '01781234567',
            'password' => 'A fresh test passphrase', 'password_confirmation' => 'A fresh test passphrase', 'branch_id' => $branch,
        ])->assertRedirectToRoute('account.dashboard');
        $student = User::where('email', 'catalogue-student@example.test')->sole();
        $this->get(route('account.admission-selection'))->assertOk()
            ->assertSeeText(__('catalogue.course_application'))
            ->assertSeeText(__('catalogue.stipend_application'))
            ->assertSeeText(__('catalogue.experience_certificate'))
            ->assertSee('href="'.route('courses.index').'" data-i18n="catalogue.course_application"', false)
            ->assertSee('href="'.route('courses.index').'" data-i18n="catalogue.stipend_application"', false)
            ->assertSee('href="'.route('courses.index').'" data-i18n="catalogue.experience_certificate"', false)
            ->assertDontSee('name="offering_id"', false)
            ->assertDontSee('name="offering_id" value="'.$otherOffering.'"', false);
        $choice = ['offering_id' => $offering, 'branch_id' => $branch, 'course_id' => $course, 'session_id' => $session, 'batch_id' => $batch];
        $this->postJson(route('account.admission-selection.store'), array_replace($choice, ['batch_id' => $otherBatch]))
            ->assertUnprocessable()->assertJsonValidationErrors('batch_id');
        $this->postJson(route('account.admission-selection.store'), array_replace($choice, ['session_id' => $otherSession]))
            ->assertUnprocessable()->assertJsonValidationErrors('offering_id');
        $this->post(route('account.admission-selection.store'), $choice)->assertRedirectToRoute('account.admission-selection');
        $this->get(route('account.admission-selection'))->assertOk()->assertSeeText(__('catalogue.selection_saved'));
        $application = Application::factory()->create([
            'applicant_id' => $student->id, 'admission_offering_id' => $offering, 'admission_session_id' => $session,
            'admission_form_version_id' => $version, 'batch_id' => $batch, 'submission_key' => (string) Str::uuid(), 'status' => 'approved',
        ]);

        $this->asVerifiedOffice($admin)->put(route('catalogue.directory.update', ['branches', $branch]), array_replace($branchData, ['is_active' => false]))
            ->assertRedirect();
        $this->get(route('account.admission-selection'))->assertOk()->assertSeeText(__('catalogue.selection_expired'));
        $this->get(route('register'))->assertOk()->assertSeeText(__('catalogue.no_registration_branches'));
        $this->postJson(route('register.store'), [
            'name' => 'Blocked student', 'email' => 'new-student@example.test', 'username' => 'new-student', 'mobile' => '01781234444',
            'password' => 'A fresh test passphrase', 'password_confirmation' => 'A fresh test passphrase', 'branch_id' => $branch,
        ])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->postJson(route('account.admission-selection.store'), $choice)->assertUnprocessable()->assertJsonValidationErrors('offering_id');
        $this->assertSame($branch, $student->refresh()->primary_branch_id);
        $this->assertModelExists($application);
    }

    public function test_expired_sessions_cannot_take_new_selections(): void
    {
        $this->seed();
        $this->freezeTime();
        $branch = $this->branch('seat-test');
        $course = $this->course('deadline-training');
        $session = $this->createSession('deadline');
        $offering = $this->offering($session, $branch, $course);
        $student = $this->account('student', $branch)->refresh();
        DB::table('admission_sessions')->where('id', $session)->update(['published_at' => now(), 'closes_at' => now()]);
        $this->actingAs($student, 'web')->withSession(['web_auth_version' => $student->auth_version]);

        $this->postJson(route('account.admission-selection.store'), [
            'offering_id' => $offering, 'branch_id' => $branch, 'course_id' => $course, 'session_id' => $session,
        ])->assertUnprocessable()->assertJsonValidationErrors('offering_id');
    }

    public function test_admin_session_setup_reports_each_missing_step_and_publishes_on_the_course_page(): void
    {
        $this->freezeTime();
        $this->seed();
        $this->asVerifiedOffice($this->account('admin'));
        $branch = $this->branch('publication-branch');
        $course = $this->course('publication-course');
        $dates = $this->sessionDates('publication-session');
        $this->post(route('catalogue.sessions.store'), $dates)->assertRedirect();
        $session = DB::table('admission_sessions')->where('code', $dates['code'])->value('id');
        $this->withSession(['preferred_language' => 'en'])->get(route('catalogue.sessions.show', $session))
            ->assertOk()->assertSeeText(__('catalogue.visibility_draft', [], 'en'))
            ->assertSeeText(__('catalogue.missing_active_offer', [], 'en'))
            ->assertSeeText(__('catalogue.missing_published_form', [], 'en'));
        $publish = route('catalogue.sessions.publication', $session);
        $this->postJson($publish, ['publication' => 'publish'])->assertUnprocessable()
            ->assertJsonValidationErrors('publication')->assertJsonStructure(['message', 'reference', 'errors']);
        $this->post(route('catalogue.offerings.store', $session), [
            'branch_id' => $branch, 'course_id' => $course, 'capacity' => 20, 'fee' => '100', 'is_active' => true,
        ])->assertRedirect();
        $version = $this->draftVersion($session, 'Publication declaration');
        $this->postJson($publish, ['publication' => 'publish'])->assertUnprocessable()
            ->assertJsonPath('errors.publication.0', __('catalogue.missing_published_form'));
        $this->post(route('catalogue.versions.publish', [$session, $version]))->assertRedirect();
        $page = route('courses.show', 'publication-course');
        $this->get($page)->assertOk()->assertDontSeeText('Test admission session');
        $this->post($publish, ['publication' => 'publish'])->assertRedirect();
        $this->get($page)->assertOk()->assertSeeText('Test admission session')->assertSeeText('BDT 100.00');
        $this->get(route('catalogue.sessions.show', $session))->assertOk()
            ->assertSeeText(__('catalogue.visibility_ready'))->assertSee($page);
        $this->post($publish, ['publication' => 'archive'])->assertRedirect();
        $this->get($page)->assertOk()->assertDontSeeText('Test admission session');
        $this->post($publish, ['publication' => 'publish'])->assertRedirect();
        $this->get($page)->assertOk()->assertSeeText('Test admission session');
        DB::table('admission_sessions')->where('id', $session)->update(['closes_at' => now()->subMinute()]);
        $this->get($page)->assertOk()->assertDontSeeText('Test admission session');
        $this->postJson($publish, ['publication' => 'publish'])->assertUnprocessable()
            ->assertJsonPath('errors.publication.0', __('catalogue.session_expired'));
    }

    public function test_published_upcoming_session_is_visible_but_cannot_be_selected_until_it_opens(): void
    {
        $this->freezeTime();
        $this->seed();
        $branch = $this->branch('future-branch');
        $course = $this->course('future-course');
        $session = $this->createSession('future-intake');
        DB::table('admission_sessions')->where('id', $session)->update(['opens_at' => now()->addHours(2)]);
        $offering = $this->offering($session, $branch, $course);
        $this->asVerifiedOffice($this->account('admin'));
        $version = $this->draftVersion($session, 'Future declaration');
        $this->post(route('catalogue.versions.publish', [$session, $version]))->assertRedirect();
        $this->post(route('catalogue.sessions.publication', $session), ['publication' => 'publish'])->assertRedirect();
        $this->withSession(['preferred_language' => 'en'])->get(route('courses.show', 'future-course'))->assertOk()
            ->assertSeeText('Upcoming')->assertSeeText(__('catalogue.admission_not_started', [], 'en'))
            ->assertDontSee('data-i18n="catalogue.sign_in_select"', false);
        $student = $this->account('student', $branch)->refresh();
        $this->actingAs($student, 'web')->withSession(['web_auth_version' => $student->auth_version]);
        $choice = ['offering_id' => $offering, 'branch_id' => $branch, 'course_id' => $course, 'session_id' => $session];
        $this->postJson(route('account.admission-selection.store'), $choice)->assertUnprocessable()->assertJsonValidationErrors('offering_id');
        $this->travel(3)->hours();
        $this->post(route('account.admission-selection.store'), $choice)->assertRedirect();
        $this->get(route('courses.show', 'future-course'))->assertOk()->assertDontSee('data-i18n="catalogue.admission_not_started"', false);
    }

    public function test_three_demo_sessions_are_visible_and_rerunning_the_seeder_preserves_office_edits(): void
    {
        $this->seed();
        $this->branch('demo-branch');
        $this->course('demo-driving');
        $this->seed(DemoAdmissionSessionsSeeder::class);
        $this->assertDatabaseCount('admission_sessions', 3);
        $session = DB::table('admission_sessions')->where('code', 'demo-driving-session-1')->value('id');
        DB::table('admission_sessions')->where('id', $session)->update(['title_en' => 'Office edited session']);
        $this->seed(DemoAdmissionSessionsSeeder::class);
        $this->assertDatabaseCount('admission_sessions', 3);
        $this->assertDatabaseCount('admission_offerings', 3);
        $this->assertDatabaseCount('admission_form_versions', 3);
        $this->withSession(['preferred_language' => 'en'])->get(route('courses.show', 'demo-driving'))->assertOk()
            ->assertSeeText('Office edited session')->assertSeeText('Demo Driving Admission Session 2')
            ->assertSeeText('Demo Driving Admission Session 3')->assertDontSee('data-i18n="catalogue.no_current_offerings"', false);
    }

    public function test_course_hides_unready_offerings_and_admin_explains_inactive_dependencies(): void
    {
        $this->seed();
        $this->freezeTime();
        $this->asVerifiedOffice($this->account('admin'));
        $branch = $this->branch('visible-branch');
        $course = $this->course('visible-course');
        $session = $this->createSession('visible-intake');
        $offer = $this->offering($session, $branch, $course);
        DB::table('admission_sessions')->where('id', $session)->update(['published_at' => now()]);
        $page = route('courses.show', 'visible-course');
        $this->get($page)->assertOk()->assertViewHas('offerings', fn ($rows) => $rows->isEmpty());
        $version = $this->draftVersion($session, 'Visibility declaration');
        $this->post(route('catalogue.versions.publish', [$session, $version]))->assertRedirect();
        $this->get($page)->assertOk()->assertViewHas('offerings', fn ($rows) => $rows->count() === 1);
        DB::table('admission_offerings')->where('id', $offer)->update(['is_active' => false]);
        $this->get($page)->assertOk()->assertViewHas('offerings', fn ($rows) => $rows->isEmpty());
        DB::table('admission_offerings')->where('id', $offer)->update(['is_active' => true]);
        DB::table('branches')->where('id', $branch)->update(['is_active' => false]);
        $this->get($page)->assertOk()->assertViewHas('offerings', fn ($rows) => $rows->isEmpty());
        $this->get(route('catalogue.sessions.show', $session))->assertOk()
            ->assertSee('data-i18n="catalogue.branch_inactive"', false);
        DB::table('branches')->where('id', $branch)->update(['is_active' => true]);
        DB::table('courses')->where('id', $course)->update(['is_active' => false]);
        $this->get($page)->assertNotFound();
        $this->get(route('catalogue.sessions.show', $session))->assertOk()
            ->assertSee('data-i18n="catalogue.course_inactive"', false);
    }

    private function draftVersion(int $session, string $declaration): int
    {
        $this->post(route('catalogue.versions.store', $session), [
            'declaration_bn' => 'পরীক্ষার ঘোষণাপত্র', 'declaration_en' => $declaration,
            'identity_document' => 'nid', 'education_document' => true, 'min_age' => '১৮', 'max_age' => '৪৫',
        ])->assertRedirect();

        return DB::table('admission_form_versions')->where('admission_session_id', $session)->latest('version')->value('id');
    }

    /** @return array<string, string> */
    private function sessionDates(string $code): array
    {
        return ['code' => $code, 'title_bn' => 'পরীক্ষার সেশন', 'title_en' => 'Test admission session',
            'opens_at' => now()->subHour()->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i'),
            'closes_at' => now()->addDay()->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i'),
            'age_reference_date' => now()->toDateString()];
    }

    private function createSession(string $code): int
    {
        return DB::table('admission_sessions')->insertGetId(array_replace($this->sessionDates($code), [
            'opens_at' => now()->subHour(), 'closes_at' => now()->addDay(),
        ]));
    }

    private function branch(string $code): int
    {
        return DB::table('branches')->insertGetId(['code' => $code, 'name_bn' => 'নমুনা শাখা', 'name_en' => 'Sample branch', 'is_active' => true]);
    }

    private function course(string $code): int
    {
        return DB::table('courses')->insertGetId(['code' => $code, 'title_bn' => 'নমুনা কোর্স', 'title_en' => 'Sample course', 'is_active' => true]);
    }

    private function offering(int $session, int $branch, int $course): int
    {
        return DB::table('admission_offerings')->insertGetId([
            'admission_session_id' => $session, 'branch_id' => $branch, 'course_id' => $course, 'capacity' => 20, 'is_active' => true,
        ]);
    }

    private function batch(int $offering, string $code): int
    {
        return DB::table('batches')->insertGetId([
            'admission_offering_id' => $offering, 'code' => $code, 'title_bn' => 'নমুনা ব্যাচ', 'title_en' => 'Sample batch', 'capacity' => 10, 'is_active' => true,
        ]);
    }

    private function account(string $role, ?int $branch = null): User
    {
        $user = User::factory()->create(['primary_branch_id' => $branch]);
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id')]);

        return $user;
    }
}
