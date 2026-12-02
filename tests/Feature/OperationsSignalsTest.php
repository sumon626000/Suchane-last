<?php

namespace Tests\Feature;

use App\Http\Middleware\SecurityHeaders;
use App\Models\User;
use App\Support\OperationsBackup;
use App\Support\OperationSignals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class OperationsSignalsTest extends TestCase
{
    use RefreshDatabase;

    public function test_server_error_returns_a_correlation_id_without_exception_context(): void
    {
        Route::get('/api/fixture-error', fn () => throw new RuntimeException('PRIVATE-TEST-MESSAGE'))
            ->name('api.fixture-error')->middleware(SecurityHeaders::class);
        $response = $this->withHeaders(['X-Request-Id' => 'UNTRUSTED', 'Authorization' => 'Bearer PRIVATE-TEST-TOKEN'])
            ->getJson('/api/fixture-error?secret=PRIVATE-TEST-PAYLOAD')->assertInternalServerError()
            ->assertDontSee('PRIVATE-TEST')->assertDontSee('UNTRUSTED')->assertHeader('Cache-Control', 'no-store, private');
        $reference = $response->json('reference');
        $this->assertTrue(Str::isUlid($reference));
        $response->assertHeader('X-Request-Id', $reference);
        $this->assertDatabaseHas('operation_events', ['category' => 'http_failure', 'reference' => $reference, 'route_name' => 'api.fixture-error']);
        $this->postJson('/api/login')->assertUnprocessable()->assertJsonValidationErrors(['login', 'password'])->assertJsonStructure(['reference']);
    }

    public function test_operations_alerts_are_throttled_until_recovery_and_require_office_access(): void
    {
        $this->freezeTime();
        config(['operations.alert_email' => 'ops@example.test', 'mail.default' => 'array']);
        $signal = app(OperationSignals::class);
        for ($i = 0; $i < 3; $i++) {
            $signal->record('http_failure', route: 'api.fixture');
        }
        $signal->check();
        $signal->check();
        $event = DB::table('operation_incidents')->where('category', 'http_failure')->sole();
        $this->assertSame(3, $event->occurrences);
        $this->assertDatabaseHas('operation_incidents', ['category' => 'backup_missed']);
        $this->assertSame(1, DB::table('notification_deliveries')->where('delivery_key', 'ops:http_failure:1')->count());
        $notice = DB::table('notification_deliveries')->where('delivery_key', 'ops:http_failure:1')->first();
        $this->assertSame('ops@example.test', Crypt::decryptString($notice->encrypted_destination));
        $this->artisan('communications:deliver')->assertSuccessful();
        $message = Mail::mailer('array')->getSymfonyTransport()->messages()->first();
        $this->assertNotNull($message);
        $this->getJson(route('office.operations.health'))->assertUnauthorized();
        $this->office();
        $this->getJson(route('office.operations.health'))->assertOk()->assertJsonPath('database', true);
        $this->get(route('office.operations.index'))->assertOk();
        $this->post(route('office.operations.acknowledge', $event->id))->assertRedirect();
        $this->assertNotNull(DB::table('operation_incidents')->where('id', $event->id)->value('acknowledged_at'));
        $this->travel(31)->minutes();
        $signal->check();
        $this->assertNotNull(DB::table('operation_incidents')->where('id', $event->id)->value('resolved_at'));
        for ($i = 0; $i < 3; $i++) {
            $signal->record('http_failure', route: 'api.fixture');
        }
        $signal->check();
        $this->assertDatabaseHas('notification_deliveries', ['delivery_key' => 'ops:http_failure:2', 'status' => 'queued']);
    }

    public function test_failed_scheduled_snapshot_is_recorded_and_same_day_queues_once(): void
    {
        config(['operations.key' => 'invalid-key', 'cache.default' => 'array']);
        $backup = app(OperationsBackup::class);
        $day = today('Asia/Dhaka')->toDateString();
        $id = $backup->queue(scheduleDate: $day);
        $this->assertSame($id, $backup->queue(scheduleDate: $day));
        $this->assertDatabaseCount('operation_backups', 1);
        $this->assertSame($id, $backup->work());
        $this->assertDatabaseHas('operation_backups', ['id' => $id, 'status' => 'failed', 'failure_code' => 'backup_key_required']);
        $this->assertDatabaseHas('operation_events', ['reference' => $id, 'category' => 'backup_failure']);
        $this->assertSame($id, $backup->queue(scheduleDate: $day));
        $this->assertDatabaseHas('operation_backups', ['id' => $id, 'status' => 'failed']);
        $this->artisan('operations:backup', ['--scheduled' => true, '--retry-failed' => true])->expectsOutput($id)->assertSuccessful();
        $this->assertDatabaseHas('operation_backups', ['id' => $id, 'status' => 'queued', 'failure_code' => null]);
        $this->assertDatabaseCount('operation_backups', 1);
    }

    private function office(): void
    {
        $this->seed();
        $actor = User::factory()->create()->forceFill(['office_mfa_secret' => 'TEST', 'office_mfa_last_step' => 1]);
        $actor->save();
        DB::table('role_user')->insert(['user_id' => $actor->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);
        $this->actingAs($actor->refresh(), 'office')->withSession(['office_auth_version' => $actor->auth_version, 'preferred_language' => 'en']);
    }
}
