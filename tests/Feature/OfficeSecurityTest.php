<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\OfficeTotp;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class OfficeSecurityTest extends TestCase
{
    use RefreshDatabase;

    private const string TestKey = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

    public function test_rfc_6238_counter_verification_uses_the_expected_time_step(): void
    {
        $this->travelTo(CarbonImmutable::createFromTimestampUTC(59));

        $this->assertSame(1, app(OfficeTotp::class)->matchingStep(self::TestKey, '287082'));
    }

    public function test_office_password_then_enrollment_are_required_and_logout_keeps_student_signed_in(): void
    {
        $this->seed();
        $student = User::factory()->create(['password' => 'A test passphrase']);
        $office = $this->staff('admin');
        $this->get('/admin')->assertOk()->assertViewHas('screen', 'office_login')
            ->assertHeader('Cache-Control', 'no-store, private')->assertDontSee('id="portal-navigation"', false);
        $this->post(route('login.store'), ['login' => $student->email, 'password' => 'A test passphrase'])->assertRedirectToRoute('account.profile');
        $this->get('/admin')->assertOk()->assertViewHas('screen', 'office_login');
        $this->postJson(route('login.store'), ['login' => $office->email, 'password' => 'A test passphrase'])->assertUnprocessable();

        $this->post(route('office.login.store'), ['login' => $office->email, 'password' => 'A test passphrase'])->assertRedirectToRoute('office.challenge');
        $this->assertGuest('office');
        $this->get(route('portal-admin.contents.index'))->assertRedirectToRoute('office.login');
        $challenge = $this->get(route('office.challenge'))->assertOk();
        $key = session('office_pending.secret');
        $challenge->assertSee($key);
        $this->postJson(route('office.challenge.verify'), ['code' => 'invalid'])->assertUnprocessable();

        $this->post(route('office.challenge.verify'), ['code' => $this->totpCode($key)])->assertRedirectToRoute('office.recovery');
        $codes = session('office_plain_codes');
        $this->assertCount(8, $codes);
        $this->assertNotSame($key, DB::table('users')->where('id', $office->id)->value('office_mfa_secret'));
        $this->get(route('office.recovery'))->assertOk()->assertSee($codes[0]);
        $this->get(route('office.recovery'))->assertRedirectToRoute('office.dashboard');
        $this->get('/admin')->assertRedirectToRoute('office.dashboard');
        $this->get(route('portal-admin.contents.index'))->assertOk();

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->get(route('office.dashboard'))->assertOk();
        $this->post(route('login.store'), ['login' => $student->email, 'password' => 'A test passphrase'])->assertRedirectToRoute('account.profile');
        $this->post(route('office.logout'))->assertRedirectToRoute('office.login');
        $this->get(route('account.profile'))->assertOk()->assertSeeText($student->name);
        $this->get(route('office.dashboard'))->assertRedirectToRoute('office.login');
    }

    public function test_office_codes_are_single_use_and_api_requires_authenticator_mfa(): void
    {
        $this->seed();
        $admin = $this->staff('admin');
        $data = ['login' => $admin->email, 'password' => 'A test passphrase'];
        $this->postJson(route('api.login'), $data)->assertForbidden()->assertJsonPath('code', 'MFA_ENROLLMENT_REQUIRED');
        $admin->forceFill(['office_mfa_secret' => self::TestKey, 'office_mfa_last_step' => 0])->save();
        $this->postJson(route('api.login'), $data)->assertUnprocessable()->assertJsonPath('code', 'MFA_REQUIRED');
        $code = $this->totpCode(self::TestKey);
        $token = $this->postJson(route('api.login'), $data + ['mfa_code' => $code])->assertOk()->json('token');
        $this->withToken($token)->getJson(route('api.office.stats'))->assertOk()->assertJsonStructure(['students', 'applications', 'branches']);
        $this->postJson(route('api.login'), $data + ['mfa_code' => $code])->assertUnprocessable()->assertJsonPath('code', 'MFA_REQUIRED');

        $recovery = app(OfficeTotp::class)->replaceRecoveryCodes($admin)[0];
        $this->post(route('office.login.store'), $data)->assertRedirectToRoute('office.challenge');
        $this->post(route('office.challenge.verify'), ['code' => $recovery])->assertRedirectToRoute('office.dashboard');
        $this->post(route('office.logout'))->assertRedirect();
        $this->post(route('office.login.store'), $data)->assertRedirect();
        $this->postJson(route('office.challenge.verify'), ['code' => $recovery])->assertUnprocessable();
    }

    public function test_content_editor_can_manage_the_cms_without_access_to_accounts_or_audit(): void
    {
        $this->seed();
        $this->asVerifiedOffice($this->staff('portal-editor'));

        $this->get(route('portal-admin.contents.index'))->assertOk();
        $this->get(route('office.audit'))->assertForbidden();
        $this->get(route('office.users'))->assertForbidden();
    }

    public function test_branch_manager_only_manages_students_in_the_assigned_branch(): void
    {
        $this->seed();
        $branchA = DB::table('branches')->insertGetId(['code' => 'first', 'name_bn' => 'প্রথম', 'name_en' => 'First']);
        $branchB = DB::table('branches')->insertGetId(['code' => 'second', 'name_bn' => 'দ্বিতীয়', 'name_en' => 'Second']);
        $manager = $this->staff('branch-manager', $branchA);
        $inside = User::factory()->create(['primary_branch_id' => $branchA]);
        $outside = User::factory()->create(['primary_branch_id' => $branchB]);
        $this->asVerifiedOffice($manager);

        $this->get(route('office.users'))->assertOk()->assertSee($inside->email)->assertDontSee($outside->email);
        $this->get(route('office.users', ['search' => $outside->email]))->assertOk()
            ->assertViewHas('accounts', fn ($accounts): bool => $accounts->isEmpty());
        $this->get(route('office.dashboard'))->assertOk()->assertViewHas('summary', fn (array $summary): bool => $summary['branches'] === 1);
        $this->putJson(route('office.users.update', $outside), ['action' => 'deactivate'])->assertNotFound();
        $this->putJson(route('office.users.update', $inside), ['action' => 'role', 'role' => 'portal-editor'])->assertForbidden();
        $this->put(route('office.users.update', $inside), ['action' => 'deactivate'])->assertRedirectToRoute('office.users');
        $this->assertFalse($inside->refresh()->is_active);
        $this->assertTrue($outside->refresh()->is_active);
        $this->assertDatabaseHas('audit_events', ['action' => 'office.account_deactivate', 'actor_id' => $manager->id, 'subject_id' => $inside->id]);
        $this->get(route('portal-admin.contents.index'))->assertForbidden();
    }

    public function test_office_email_change_requires_password_and_fresh_totp(): void
    {
        $this->seed();
        $admin = $this->staff('admin');
        $this->asVerifiedOffice($admin);
        $data = [
            'action' => 'email', 'email' => 'updated-office@example.test', 'current_password' => 'A test passphrase',
        ];
        $this->get(route('office.settings'))->assertOk();
        $this->putJson(route('office.settings.update'), $data + ['code' => 'not-an-otp'])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->put(route('office.settings.update'), $data + ['code' => $this->totpCode(self::TestKey)])->assertRedirectToRoute('office.settings');
        $this->assertSame('updated-office@example.test', $admin->refresh()->email);
        $this->assertSame(2, $admin->auth_version);

        $this->travel(1)->minutes();
        $this->put(route('office.settings.update'), [
            'action' => 'password', 'current_password' => 'A test passphrase', 'code' => $this->totpCode(self::TestKey),
            'password' => 'Another secure passphrase', 'password_confirmation' => 'Another secure passphrase',
        ])->assertRedirectToRoute('office.settings');
        $this->assertTrue(Hash::check('Another secure passphrase', $admin->refresh()->password));
        $this->assertSame(3, $admin->auth_version);
    }

    public function test_central_office_can_remove_inactive_unused_student_accounts_and_preserves_support_history(): void
    {
        $this->seed();
        $admin = $this->staff('admin');
        $unused = $this->staff('student');
        $retained = $this->staff('student');
        $unused->forceFill(['is_active' => false])->save();
        $retained->forceFill(['is_active' => false])->save();
        DB::table('support_requests')->insert([
            'requester_id' => $retained->id, 'reference' => 'sample-support', 'encrypted_message' => 'fixture', 'status' => 'open',
        ]);
        $this->asVerifiedOffice($admin);
        $confirmation = ['confirmation' => 'yes', 'current_password' => 'A test passphrase'];

        $this->deleteJson(route('office.users.remove', $retained), $confirmation)->assertUnprocessable()->assertJsonValidationErrors('confirmation');
        $this->delete(route('office.users.remove', $unused), $confirmation)->assertRedirectToRoute('office.users');

        $this->assertModelExists($retained);
        $this->assertModelMissing($unused);
    }

    public function test_office_dashboard_shows_payment_and_operations_indicators_only_to_permitted_staff(): void
    {
        $this->seed();
        $this->asVerifiedOffice($this->staff('admin'))->withSession(['preferred_language' => 'en']);
        $this->get(route('office.dashboard'))->assertOk()->assertSeeText('Open payment attempts')->assertSeeText('No completed backup');
        DB::table('operation_backups')->insert([
            'id' => (string) Str::ulid(), 'status' => 'ready', 'finished_at' => '2026-11-30 01:30:00',
        ]);
        $this->get(route('office.dashboard'))->assertOk()->assertSeeText('Open system incidents')->assertSeeText('30-11-2026 07:30');
        $this->asVerifiedOffice($this->staff('portal-editor'))->withSession(['preferred_language' => 'en']);
        $this->get(route('office.dashboard'))->assertOk()->assertDontSee('data-i18n="accounts.summary_payments"', false)
            ->assertDontSee('data-i18n="accounts.summary_incidents"', false)->assertDontSeeText('30-11-2026 07:30');
    }

    public function test_duplicate_slashes_redirect_safe_navigation_to_a_same_origin_relative_path(): void
    {
        $this->get('/admin//login?view=office')
            ->assertStatus(301)->assertHeader('Location', '/admin/login?view=office')->assertHeader('Cache-Control', 'no-store, private');
        $this->post('/admin//login')->assertNotFound();
    }

    public function test_only_the_verified_admin_can_view_smtp_and_passwords_are_never_rendered(): void
    {
        $this->seed();
        config(['mail.mailers.smtp.password' => 'secret-smtp-example']);
        $this->get(route('office.smtp.index'))->assertRedirectToRoute('office.login');
        $this->asVerifiedOffice($this->staff('portal-editor'))->get(route('office.smtp.index'))->assertForbidden();
        $this->asVerifiedOffice($this->staff('admin'))->get(route('office.smtp.index'))->assertOk()
            ->assertSee('MAIL_REQUIRE_TLS')->assertDontSee('secret-smtp-example', false);
        $this->postJson(route('office.smtp.test'), ['current_password' => 'invalid'])->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');
    }

    private function staff(string $role, ?int $branch = null): User
    {
        $user = User::factory()->create(['password' => 'A test passphrase']);
        $data = ['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id')];
        if ($branch === null) {
            DB::table('role_user')->insert($data);
        } else {
            DB::table('branch_role_user')->insert($data + ['branch_id' => $branch]);
        }

        return $user;
    }

    private function totpCode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits = implode('', array_map(fn (string $char): string => sprintf('%05b', strpos($alphabet, $char)), str_split($secret)));
        $bytes = array_map('bindec', str_split(substr($bits, 0, strlen($bits) - strlen($bits) % 8), 8));
        $hmac = hash_hmac('sha1', hex2bin(sprintf('%016x', intdiv(now()->timestamp, 30))), pack('C*', ...$bytes), true);
        $part = substr($hmac, ord(substr($hmac, -1)) % 16, 4);

        return sprintf('%06d', (hexdec(bin2hex($part)) & 2147483647) % 1000000);
    }
}
