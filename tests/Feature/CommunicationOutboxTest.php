<?php

namespace Tests\Feature;

use App\Models\PortalEntry;
use App\Models\User;
use App\Support\PortalSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class CommunicationOutboxTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_registration_queues_a_localized_message_and_transport_failure_keeps_the_account(): void
    {
        config(['mail.default' => 'array']);
        $intake = $this->intake();
        $address = 'new-student-test@example.test';
        $data = ['name' => 'New Demo Student', 'email' => $address, 'username' => 'new-demo-student', 'mobile' => '01811223344',
            'branch_id' => $intake['branch'], 'password' => 'Verification password', 'password_confirmation' => 'Verification password'];
        $this->withSession(['preferred_language' => 'en'])->post(route('register.store'), $data)->assertRedirect();
        $account = User::query()->where('email', $address)->sole();
        $row = DB::table('notification_deliveries')->sole();
        $this->assertSame('registered', $row->event_code);
        $this->assertSame('en', $row->locale);
        $this->assertSame('queued', $row->status);
        $this->assertStringNotContainsString($address, $row->encrypted_destination);
        $realMailer = Mail::getFacadeRoot();
        Mail::shouldReceive('to')->once()->with($address)->andThrow(new RuntimeException('Fixture transport failure with private diagnostic.'));
        $this->artisan('communications:deliver')->assertSuccessful();
        Mail::swap($realMailer);
        $this->assertDatabaseHas('notification_deliveries', ['id' => $row->id, 'status' => 'uncertain', 'failure_code' => 'transport_result_unknown', 'attempts' => 1]);
        $this->assertDatabaseHas('users', ['id' => $account->id]);
        $this->office();
        $retry = route('office.communications.retry', $row->id);
        $this->postJson($retry)->assertUnprocessable()->assertJsonValidationErrors('delivery');
        $this->post($retry, ['confirmed' => 1])->assertRedirect();
        $this->postJson($retry, ['confirmed' => 1])->assertUnprocessable();
        $this->artisan('communications:deliver')->assertSuccessful();
        $this->artisan('communications:deliver')->assertSuccessful();
        $this->assertDatabaseHas('notification_deliveries', ['id' => $row->id, 'status' => 'simulated', 'attempts' => 2, 'sent_at' => null]);
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $this->assertSame('Welcome to Suchana', $messages->first()->getOriginalMessage()->getSubject());
        $this->assertStringContainsString('/student', $messages->first()->getOriginalMessage()->getTextBody());
    }

    public function test_application_notifications_are_once_per_actual_transition(): void
    {
        Storage::fake('admission_documents');
        $intake = $this->intake();
        $draft = $this->openDraft();
        foreach (['photo' => [300, 300], 'signature' => [100, 80], 'nid' => [210, 140]] as $kind => [$width, $height]) {
            $this->postJson(route('account.ebt.documents.store', [$draft->id, $kind]), ['file' => UploadedFile::fake()->image('sample.png', $width, $height)])->assertCreated();
        }
        $values = $this->formData($intake['district'], $intake['upazila']);
        $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $values, 'review') + ['consent' => 1])->assertOk();
        $route = route('account.ebt.submit', $draft->id);
        $this->postJson($route, ['submission' => 'initial'])->assertOk();
        $this->postJson($route, ['submission' => 'initial'])->assertOk();
        $this->assertDatabaseCount('notification_deliveries', 2);
        $this->assertDatabaseHas('notification_deliveries', ['event_code' => 'application_student', 'recipient_user_id' => $intake['student']->id]);
        $this->assertDatabaseHas('notification_deliveries', ['event_code' => 'application_office', 'recipient_user_id' => null]);
        $this->office();
        $review = DB::table('application_reviews')->where('application_id', $draft->id)->max('id');
        $this->put(route('office.applications.update', $draft->id), ['status' => 'verified', 'revision' => $review])->assertRedirect();
        $this->put(route('office.applications.update', $draft->id), ['status' => 'verified', 'revision' => $review])->assertRedirect();
        $this->assertDatabaseCount('notification_deliveries', 3);
        $this->assertDatabaseHas('notification_deliveries', ['event_code' => 'application_status', 'recipient_user_id' => $intake['student']->id]);
    }

    public function test_public_support_is_private_in_office_and_mail_contains_reference_only(): void
    {
        config(['mail.default' => 'array']);
        $this->seed();
        $note = 'Private fixture message with a unique reference.';
        $this->get(route('portal.section', 'contact'))->assertOk()->assertSee(route('support.store'));
        $this->postJson(route('support.store'), ['name' => 'Demo visitor', 'email' => 'visitor@example.test', 'message' => $note])
            ->assertCreated()->assertJsonStructure(['message', 'reference']);
        $row = DB::table('support_requests')->sole();
        $this->assertStringNotContainsString($note, $row->encrypted_message);
        $inbox = route('office.communications.inbox', ['request' => $row->id]);
        $this->get($inbox)->assertRedirect(route('office.login'));
        $this->office();
        $this->get($inbox)->assertOk()->assertSeeText($note);
        $this->put(route('office.communications.status', $row->id), ['status' => 'resolved'])->assertRedirect();
        $this->delete(route('office.communications.archive', $row->id))->assertRedirect();
        $this->assertDatabaseHas('support_requests', ['id' => $row->id, 'status' => 'archived']);
        $this->artisan('communications:deliver')->assertSuccessful();
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString($row->reference, $message->getTextBody());
        $this->assertStringNotContainsString($note, $message->getTextBody());
        $this->assertStringNotContainsString('visitor@example.test', $message->getTextBody());
    }

    public function test_notice_broadcast_only_queues_published_articles_and_uses_custom_recipient_language_templates(): void
    {
        config(['mail.default' => 'array']);
        $intake = $this->intake();
        $this->office();
        $intake['student']->forceFill(['preferred_locale' => 'en'])->save();
        $inactive = User::factory()->create(['is_active' => false]);
        $draft = PortalEntry::create(['kind' => PortalSection::Notices, 'slug' => 'internal-draft', 'title_bn' => 'খসড়া', 'title_en' => 'Draft notice']);
        $notice = PortalEntry::create(['kind' => PortalSection::Notices, 'slug' => 'active-notice', 'title_bn' => 'প্রকাশিত', 'title_en' => 'Active notice', 'published_at' => now()]);
        $this->get(route('office.communications.index'))->assertOk()->assertSeeText('Email delivery log');
        $this->put(route('office.communications.template'), [
            'event' => 'notice', 'locale' => 'en', 'subject' => 'Update {{title}}', 'message' => 'This is an update. {{link}}', 'is_active' => 1,
        ])->assertRedirect();
        $this->post(route('office.communications.broadcast', $draft->id), ['confirmed' => 1])->assertNotFound();
        $route = route('office.communications.broadcast', $notice->id);
        $this->post($route, ['confirmed' => 1])->assertRedirect();
        $this->post($route, ['confirmed' => 1])->assertRedirect();
        $this->artisan('communications:deliver')->assertSuccessful();
        $this->artisan('communications:deliver')->assertSuccessful();
        $this->assertDatabaseCount('notice_broadcasts', 1);
        $this->assertDatabaseMissing('notification_deliveries', ['event_code' => 'notice', 'recipient_user_id' => $inactive->id]);
        $row = DB::table('notification_deliveries')->where('recipient_user_id', $intake['student']->id)->sole();
        $payload = json_decode(Crypt::decryptString($row->encrypted_payload), true);
        $this->assertSame('Update Active notice', $payload['subject']);
        $this->assertSame('simulated', $row->status);
    }

    private function office(): void
    {
        $actor = User::factory()->create()->forceFill(['office_mfa_secret' => 'TEST', 'office_mfa_last_step' => 10]);
        $actor->save();
        DB::table('role_user')->insert(['user_id' => $actor->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);
        $this->actingAs($actor->refresh(), 'office')->withSession(['office_auth_version' => $actor->auth_version, 'preferred_language' => 'en']);
    }
}
