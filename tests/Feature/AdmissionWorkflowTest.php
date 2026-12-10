<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use App\Support\AdmissionWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AdmissionWorkflowTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_student_submission_is_idempotent_and_public_tracking_shows_only_state(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        $route = route('account.ebt.submit', $draft->id);
        $this->postJson($route, ['submission' => 'initial'])->assertUnprocessable()->assertJsonValidationErrors('application');
        $this->complete($draft, $intake);
        $reference = $this->postJson($route, ['submission' => 'initial'])->assertOk()->json('reference');
        $this->assertMatchesRegularExpression('/^ST-[A-F0-9]{32}$/', $reference);
        $this->postJson($route, ['submission' => 'initial'])->assertOk()->assertJsonPath('reference', $reference);
        $this->assertDatabaseCount('application_reviews', 1);
        $this->assertDatabaseHas('applications', ['id' => $draft->id, 'status' => 'pending', 'tracking_number' => $reference]);
        $this->get(route('account.ebt.preview', $draft->id))->assertOk()->assertSee('tracking-reference');
        $this->withSession(['preferred_language' => 'en'])->post(route('applications.track.lookup'), ['reference' => strtolower($reference)])
            ->assertOk()->assertSeeText('Pending review')->assertDontSeeText('form-test@example.test')->assertDontSeeText('SAMIR');
        $this->post(route('applications.track.lookup'), ['reference' => 'OLD-INVALID'])->assertOk()->assertSeeText('No submitted application');
        $draft->forceFill(['tracking_number' => 'SMT-2025-0007', 'status' => 'under_review'])->save();
        $this->post(route('applications.track.lookup'), ['application_no' => 'SMT-2025-0007'])->assertOk()->assertSeeText('Verified');
        $this->actingAs($this->ebtStudent($intake['branch']), 'web')->withSession(['web_auth_version' => 1])
            ->postJson($route, ['submission' => 'initial'])->assertNotFound();
    }

    public function test_active_duplicate_is_rejected_across_distinct_offer_versions(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        $this->complete($draft, $intake);
        $this->postJson(route('account.ebt.submit', $draft->id), ['submission' => 'initial'])->assertOk();
        $duplicate = $draft->replicate()->forceFill([
            'submission_key' => (string) str()->uuid(), 'tracking_number' => null, 'submitted_at' => null, 'status' => 'draft',
        ]);
        $duplicate->save();
        $this->complete($duplicate, $intake);
        $this->postJson(route('account.ebt.submit', $duplicate->id), ['submission' => 'initial'])
            ->assertUnprocessable()->assertJsonValidationErrors('application');
        $this->assertDatabaseHas('applications', ['id' => $duplicate->id, 'tracking_number' => null, 'status' => 'draft']);
    }

    public function test_scoped_office_requests_corrections_and_student_keeps_the_reference_when_resubmitting(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        $this->complete($draft, $intake);
        $url = route('account.ebt.submit', $draft->id);
        $reference = $this->postJson($url, ['submission' => 'initial'])->assertOk()->json('reference');
        $manager = $this->office('branch-manager', $intake['branch']);
        $other = DB::table('branches')->insertGetId(['code' => 'other-branch', 'name_bn' => 'অন্য শাখা', 'name_en' => 'Other branch']);
        $unassigned = $this->office('branch-manager', $other);
        $photo = DB::table('application_documents')->where('application_id', $draft->id)->where('kind', 'photo')->value('id');
        $photoUrl = route('office.applications.documents', [$draft->id, $photo]);
        $this->asOffice($unassigned)->get($photoUrl)->assertNotFound();
        $this->get(route('office.applications.show', $draft->id))->assertNotFound();
        $this->get(route('office.applications.index'))->assertOk()->assertDontSee($reference);
        $this->asOffice($manager)->get($photoUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('office.applications.show', $draft->id))->assertOk()->assertSee($reference);
        $filter = ['status' => 'pending', 'student' => $intake['student']->mobile, 'course' => $intake['course'], 'session' => $intake['session']];
        $this->get(route('office.applications.index', $filter))->assertOk()->assertSee($reference);
        $export = $this->get(route('office.applications.export', $filter))->assertOk()->assertDownload('applications.csv');
        $this->assertStringContainsString($reference, $export->streamedContent());
        $this->assertStringNotContainsString($intake['student']->mobile, $export->streamedContent());
        $revision = app(AdmissionWorkflow::class)->latestAction($draft);
        $this->decision($draft, 'correction_requested', $revision)->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->put(route('office.applications.update', $draft->id), [
            'status' => 'correction_requested', 'revision' => $revision,
            'note' => 'Please correct the address.', 'correction_items' => "Present address\nIdentity document",
        ])->assertRedirect();
        $this->assertNull($draft->refresh()->consented_at);
        $this->assertNotSame('Please correct the address.', DB::table('application_reviews')->latest('id')->value('encrypted_note'));
        $this->actingAs($intake['student'], 'web')->withSession(['web_auth_version' => $intake['student']->auth_version]);
        $this->get(route('account.ebt.preview', $draft->id))->assertOk()->assertSeeText('Please correct the address.')
            ->assertSeeText('Present address')->assertSeeText('Identity document');
        $this->get(route('account.dashboard'))->assertOk()->assertSee(route('account.ebt.edit', $draft->id))
            ->assertSee(route('account.ebt.preview', $draft->id));
        $this->postJson($url, ['submission' => 'initial'])->assertOk()->assertJsonPath('reference', $reference);
        $this->assertSame('correction_requested', $draft->refresh()->status);
        $correction = ['submission' => 'correction', 'review_revision' => app(AdmissionWorkflow::class)->latestAction($draft)];
        $this->postJson($url, $correction)->assertUnprocessable();
        DB::table('admission_sessions')->where('id', $intake['session'])->update(['closes_at' => now()->subMinute()]);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, ['nationality' => 'Bangladeshi'], 'review') + ['consent' => '1'])->assertOk();
        $this->postJson($url, array_replace($correction, ['review_revision' => $revision]))->assertUnprocessable()->assertJsonValidationErrors('application');
        $this->postJson($url, $correction)->assertOk()->assertJsonPath('reference', $reference);
        $this->postJson($url, $correction)->assertOk()->assertJsonPath('reference', $reference);
        $this->assertDatabaseCount('application_reviews', 3);
        $this->assertSame('pending', $draft->refresh()->status);
    }

    public function test_last_seat_is_counted_once_reversal_releases_it_and_stale_review_is_rejected(): void
    {
        $intake = $this->intake();
        DB::table('admission_offerings')->where('id', $intake['offering'])->update(['capacity' => 1]);
        $first = $this->openDraft();
        $first->forceFill(['status' => 'pending', 'tracking_number' => 'ST-SAMPLE-1', 'submitted_at' => now()])->save();
        $second = $first->replicate()->forceFill([
            'applicant_id' => $this->ebtStudent($intake['branch'])->id, 'submission_key' => (string) str()->uuid(), 'tracking_number' => 'ST-SAMPLE-2',
        ]);
        $second->save();
        $this->asOffice($this->office('admin'));
        $this->decision($first, 'approved', 0)->assertRedirect();
        $this->decision($first, 'approved', 0)->assertRedirect();
        $this->decision($second, 'approved', 0)->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->assertDatabaseCount('application_reviews', 1);
        $this->assertDatabaseHas('admission_offerings', ['id' => $intake['offering'], 'reserved_seats' => 1]);
        $this->decision($second, 'waitlist', 0)->assertRedirect();
        $this->decision($first, 'verified', 0)->assertUnprocessable();
        $this->decision($first, 'cancelled', app(AdmissionWorkflow::class)->latestAction($first), 'Seat released.')->assertRedirect();
        $this->assertDatabaseHas('admission_offerings', ['id' => $intake['offering'], 'reserved_seats' => 0]);
        $this->decision($second, 'approved', app(AdmissionWorkflow::class)->latestAction($second))->assertRedirect();
        $this->assertDatabaseHas('admission_offerings', ['id' => $intake['offering'], 'reserved_seats' => 1]);
    }

    public function test_assignment_is_scoped_reassignable_and_protects_against_stale_updates(): void
    {
        $intake = $this->intake();
        $draft = $this->openDraft();
        $this->complete($draft, $intake);
        $this->postJson(route('account.ebt.submit', $draft->id), ['submission' => 'initial'])->assertOk();
        $staff = $this->office('branch-manager', $intake['branch']);
        $outsider = User::factory()->create();
        $this->asOffice($staff);
        $route = route('office.applications.assign', $draft->id);
        $this->put($route, ['reviewer' => $staff->id, 'previous_reviewer' => null])->assertRedirect();
        $this->assertDatabaseHas('applications', ['id' => $draft->id, 'assigned_reviewer_id' => $staff->id]);
        $this->get(route('office.applications.index', ['assigned' => 'mine']))->assertOk()->assertSee($draft->refresh()->tracking_number);
        $this->putJson($route, ['reviewer' => null, 'previous_reviewer' => null])->assertUnprocessable();
        $this->putJson($route, ['reviewer' => $outsider->id, 'previous_reviewer' => $staff->id])->assertForbidden();
        $this->put($route, ['reviewer' => null, 'previous_reviewer' => $staff->id])->assertRedirect();
        $this->assertDatabaseHas('applications', ['id' => $draft->id, 'assigned_reviewer_id' => null]);
        $noteRoute = route('office.applications.private-note', $draft->id);
        $this->put($noteRoute, ['note' => 'Private reviewer observation'])->assertRedirect();
        $this->assertNotSame('Private reviewer observation', $draft->refresh()->encrypted_private_review_note);
        $this->assertArrayNotHasKey('encrypted_private_review_note', $draft->toArray());
        $this->get(route('office.applications.show', $draft->id))->assertOk()->assertSeeText('Private reviewer observation');
        $this->putJson($noteRoute, ['note' => 'Overwrite'])->assertUnprocessable();
        $this->actingAs($intake['student'], 'web')->withSession(['web_auth_version' => $intake['student']->auth_version]);
        $this->get(route('account.ebt.preview', $draft->id))->assertOk()->assertDontSee('Private reviewer observation');
        Auth::guard('office')->logout();
        $this->put($noteRoute, ['note' => 'Unauthorized'])->assertRedirect(route('office.login'));
    }

    public function test_student_notifications_are_owned_idempotently_read_and_localized_with_deadlines(): void
    {
        $intake = $this->intake();
        $draft = $this->openDraft();
        Storage::fake('admission_documents');
        $this->complete($draft, $intake);
        $this->postJson(route('account.ebt.submit', $draft->id), ['submission' => 'initial'])->assertOk();
        $notification = DB::table('notification_deliveries')
            ->where('recipient_user_id', $intake['student']->id)->first();
        $this->assertNotNull($notification);
        $this->withSession(['preferred_language' => 'en'])->get(route('account.dashboard'))->assertOk()
            ->assertSeeText('Notifications and deadlines')->assertSeeText('Mark as read');
        $read = route('account.notifications.read', $notification->id);
        $this->put($read)->assertRedirect(route('account.dashboard'));
        $readAt = DB::table('notification_deliveries')->where('id', $notification->id)->value('read_at');
        $this->assertNotNull($readAt);
        $this->travel(1)->minutes();
        $this->put($read)->assertRedirect();
        $this->assertSame($readAt, DB::table('notification_deliveries')->where('id', $notification->id)->value('read_at'));
        $this->travelBack();
        $draft->forceFill(['status' => 'correction_requested'])->save();
        DB::table('admission_sessions')->where('id', $intake['session'])->update(['closes_at' => now()->subMinute()]);
        $this->get(route('account.dashboard'))->assertOk()->assertSeeText('The deadline has passed')
            ->assertSee(route('account.ebt.preview', $draft->id));
        $this->withSession(['preferred_language' => 'bn'])->get(route('account.dashboard'))->assertOk()
            ->assertSeeText(__('review.notifications_deadlines', [], 'bn'));
        $other = $this->ebtStudent($intake['branch']);
        $this->actingAs($other, 'web')->withSession(['web_auth_version' => $other->auth_version])
            ->put($read)->assertNotFound();
    }

    public function test_review_controls_and_shortcuts_have_english_and_bengali_labels(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        $this->complete($draft, $intake);
        $this->postJson(route('account.ebt.submit', $draft->id), ['submission' => 'initial'])->assertOk();
        $this->asOffice($this->office('branch-manager', $intake['branch']));
        foreach (['en', 'bn'] as $locale) {
            $this->withSession(['preferred_language' => $locale]);
            $this->get(route('office.dashboard'))->assertOk()
                ->assertSee(route('office.applications.index', ['assigned' => 'mine']));
            $this->get(route('office.applications.index'))->assertOk()
                ->assertSeeText(__('review.workload', [], $locale))
                ->assertSeeText(__('review.save_assignment', [], $locale));
            $this->get(route('office.applications.show', $draft->id))->assertOk()
                ->assertSeeText(__('review.before_approval', [], $locale))
                ->assertSeeText(__('review.private_note', [], $locale))
                ->assertSeeText(__('review.address_template', [], $locale));
        }
    }

    private function complete(Application $draft, array $intake): void
    {
        foreach (['photo' => [300, 300], 'signature' => [100, 80], 'nid' => [260, 200]] as $kind => [$width, $height]) {
            $this->postJson(route('account.ebt.documents.store', [$draft->id, $kind]), ['file' => UploadedFile::fake()->image('generated.png', $width, $height)])->assertCreated();
        }
        $data = $this->formData($intake['district'], $intake['upazila']);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review') + ['consent' => '1'])->assertOk();
    }

    private function decision(Application $application, string $status, int $revision, ?string $note = null): TestResponse
    {
        return $this->putJson(route('office.applications.update', $application->id), compact('status', 'revision', 'note'));
    }

    private function office(string $role, ?int $branch = null): User
    {
        $user = User::factory()->create()->forceFill(['office_mfa_secret' => 'SAMPLE', 'office_mfa_last_step' => 1]);
        $user->save();
        $assignment = ['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id')];
        if ($branch) {
            DB::table('branch_role_user')->insert($assignment + ['branch_id' => $branch]);
        } else {
            DB::table('role_user')->insert($assignment);
        }

        return $user->refresh();
    }

    private function asOffice(User $user): self
    {
        return $this->actingAs($user, 'office')->withSession(['office_auth_version' => $user->auth_version]);
    }
}
