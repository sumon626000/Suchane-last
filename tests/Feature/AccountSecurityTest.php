<?php

namespace Tests\Feature;

use App\Models\PortalAsset;
use App\Models\PortalEntry;
use App\Models\User;
use App\Support\AccountAccess;
use App\Support\PortalSection;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_validates_the_branch_and_creates_a_student_role(): void
    {
        $this->seed();
        $branch = DB::table('branches')->insertGetId(['code' => 'central', 'name_bn' => 'কেন্দ্র', 'name_en' => 'Central', 'is_active' => true]);
        $data = [
            'name' => 'Sample student', 'email' => 'Student@example.test', 'username' => 'Student123',
            'mobile' => '০১৭৮৮৮৮৮৮৮৮', 'password' => '062835', 'password_confirmation' => '062835',
        ];
        $this->get(route('register'))->assertOk()->assertSee('name="branch_id"', false);
        $this->postJson(route('register.store'), array_replace($data, [
            'branch_id' => $branch, 'password' => '62835', 'password_confirmation' => '62835',
        ]))->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->postJson(route('register.store'), $data + ['branch_id' => 999])->assertUnprocessable()->assertJsonValidationErrors('branch_id');
        $this->post(route('register.store'), $data + ['branch_id' => $branch, 'role' => 'admin'])->assertRedirectToRoute('account.dashboard');

        $student = User::sole();
        $this->assertSame('student123', $student->username);
        $this->assertSame('01788888888', $student->mobile);
        $this->assertSame($branch, $student->primary_branch_id);
        $this->assertDatabaseHas('role_user', ['user_id' => $student->id, 'role_id' => DB::table('roles')->where('code', 'student')->value('id')]);
        $this->get(route('account.profile'))->assertOk()->assertSee('student@example.test');
        $this->get(route('account.dashboard'))->assertOk()->assertSee('student@example.test')
            ->assertSee(route('account.admission-selection'))->assertSee(route('applications.track'))
            ->assertSee(route('attendance.scan'))->assertSee(route('account.profile'));
        $this->get(route('office.dashboard'))->assertRedirectToRoute('office.login');

        $this->post(route('logout'))->assertRedirectToRoute('home');
        $credentials = ['login' => $student->email, 'password' => $data['password']];
        $this->post(route('login.store'), $credentials)->assertRedirectToRoute('account.dashboard');
        $this->post(route('logout'))->assertRedirectToRoute('home');
        $this->get(route('account.admission-selection'))->assertRedirectToRoute('login');
        $this->post(route('login.store'), $credentials)->assertRedirectToRoute('account.admission-selection');
        $this->get(route('account.admission-selection'))->assertOk();
        $this->assertNull(session('resume_student_admission'));
    }

    public function test_public_sign_in_accepts_username_email_and_bangladesh_mobile(): void
    {
        $user = User::factory()->create(['username' => 'learner.one', 'mobile' => '01711111111', 'password' => 'A test passphrase']);
        foreach ([$user->username, $user->email, '+8801711111111'] as $login) {
            $this->post(route('login.store'), ['login' => $login, 'password' => 'A test passphrase'])->assertRedirectToRoute('account.profile');
            $this->get(route('account.profile'))->assertOk()->assertSeeText($user->name);
            $this->post(route('logout'))->assertRedirectToRoute('home');
        }
        $this->get(route('account.profile'))->assertRedirectToRoute('login');
    }

    public function test_inactive_accounts_are_denied_and_repeated_logins_are_throttled(): void
    {
        $user = User::factory()->create(['is_active' => false, 'password' => 'A test passphrase']);
        $data = ['login' => $user->email, 'password' => 'A test passphrase'];
        for ($attempt = 0; $attempt < 7; $attempt++) {
            $this->postJson(route('login.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('login');
        }
        $this->postJson(route('login.store'), $data)->assertTooManyRequests()->assertHeader('Retry-After');
    }

    public function test_login_and_registration_errors_return_to_their_forms_after_a_banner_image_loads(): void
    {
        Storage::fake('portal_media');
        $banner = PortalEntry::factory()->published()->create(['kind' => PortalSection::Banner]);
        $asset = PortalAsset::factory()->for($banner, 'entry')->create();
        $image = UploadedFile::fake()->image('banner.png');
        Storage::disk('portal_media')->put($asset->storage_key, file_get_contents($image->getPathname()));
        $media = route('portal.media', $asset);

        $this->get(route('login'))->assertOk()->assertSee(route('portal.media', $asset, false));
        $this->withCookie(config('session.cookie'), session()->getId());
        $this->get($media, ['Sec-Fetch-Dest' => 'image'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame(route('login'), session()->previousUrl());
        $this->post(route('login.store'), ['login' => 'unknown-student', 'password' => 'Incorrect password'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors('login');
        $this->get(route('login'))->assertOk()->assertSeeText(__('auth.failed'));

        $this->get($media, ['Sec-Fetch-Dest' => 'image'])->assertOk();
        $this->post(route('login.store'), ['login' => 'unknown-student'])
            ->assertRedirectToRoute('login')->assertSessionHasErrors('password');
        $this->assertGuest('web');

        $this->get(route('register'))->assertOk();
        $this->get($media)->assertOk();
        $this->assertSame(route('register'), session()->previousUrl());
        $this->withSession(['_previous' => ['url' => $media]])->post(route('register.store'), ['name' => 'Sample student'])
            ->assertRedirectToRoute('register')->assertSessionHasErrors(['email', 'password'])->assertSessionHasInput('name', 'Sample student');
    }

    public function test_mobile_desktop_mode_changes_keep_the_same_logged_in_session(): void
    {
        $user = User::factory()->create(['password' => 'A test passphrase']);
        $mobile = 'Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 Chrome/130.0 Mobile Safari/537.36';
        $desktop = 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130.0 Safari/537.36';
        $this->withHeader('User-Agent', $mobile)->post(route('login.store'), [
            'login' => $user->email, 'password' => 'A test passphrase',
        ])->assertRedirectToRoute('account.profile');
        $this->withCookie(config('session.cookie'), session()->getId());
        foreach ([$desktop, $mobile, $desktop] as $agent) {
            Auth::forgetGuards();
            $this->withHeader('User-Agent', $agent)->get(route('account.profile'))->assertOk()->assertSeeText($user->name);
            $this->assertAuthenticatedAs($user, 'web');
            $this->get(route('home'))->assertOk()->assertHeader('X-LiteSpeed-Cache-Control', 'no-cache')
                ->assertHeader('Vary', 'Cookie')->assertHeader('Cache-Control', 'no-store, private');
        }
    }

    public function test_remember_cookie_is_opt_in_and_is_disabled_when_credentials_are_revoked(): void
    {
        $user = User::factory()->create(['password' => 'A test passphrase']);
        $cookie = Auth::guard('web')->getRecallerName();
        $credentials = ['login' => $user->email, 'password' => 'A test passphrase'];
        $this->post(route('login.store'), $credentials)->assertCookieMissing($cookie);
        $remembered = $this->post(route('login.store'), $credentials + ['remember' => '1'])->assertCookie($cookie)->getCookie($cookie);
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie($cookie, $remembered->getValue())->get(route('account.profile'))->assertOk();

        app(AccountAccess::class)->revokeCredentials($user);
        $this->flushSession();
        Auth::forgetGuards();
        $this->get(route('account.profile'))->assertRedirectToRoute('login');
    }

    public function test_profile_photo_uses_private_storage_and_requires_an_active_owner_session(): void
    {
        Storage::fake('local');
        $account = User::factory()->create(['password' => 'A test passphrase']);
        $this->post(route('login.store'), ['login' => $account->email, 'password' => 'A test passphrase'])->assertRedirect();
        $this->get(route('account.profile'))->assertOk()
            ->assertSee('class="account-avatar-link"', false)->assertSee('name="photo"', false);
        $this->put(route('account.profile.update'), [
            'name' => 'Updated name', 'photo' => UploadedFile::fake()->image('portrait.png', 120, 120),
        ])->assertRedirectToRoute('account.profile');
        $account->refresh();
        Storage::disk('local')->assertExists($account->profile_photo_path);
        $this->get(route('home'))->assertOk()->assertSeeInOrder([
            'class="account-avatar-link"', route('account.profile'), route('account.photo'),
        ], false);
        $this->get(route('account.photo'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame(route('home'), session()->previousUrl());
        $this->get('/storage/'.$account->profile_photo_path)->assertNotFound();

        $this->post(route('logout'))->assertRedirect();
        $this->getJson(route('account.photo'))->assertUnauthorized();
        $other = User::factory()->create(['password' => 'A test passphrase']);
        $this->post(route('login.store'), ['login' => $other->email, 'password' => 'A test passphrase'])->assertRedirect();
        $this->get(route('account.photo'))->assertNotFound();
    }

    public function test_profile_validation_returns_to_the_form_after_a_media_request(): void
    {
        $account = User::factory()->create(['password' => 'A test passphrase']);
        $this->post(route('login.store'), ['login' => $account->email, 'password' => 'A test passphrase'])->assertRedirect();
        $previous = ['_previous' => ['url' => route('portal.media', 6)]];

        $this->withSession($previous)->put(route('account.profile.update'), ['name' => '', 'mobile' => 'invalid'])
            ->assertRedirectToRoute('account.profile')->assertSessionHasErrors(['name', 'mobile']);
        $this->withSession($previous)->put(route('account.profile.update'), [
            'name' => $account->name, 'email' => 'new-address@example.test', 'current_password' => 'incorrect',
        ])->assertRedirectToRoute('account.profile')->assertSessionHasErrors('current_password');
        $this->assertNotSame('new-address@example.test', $account->refresh()->email);
    }

    public function test_password_reset_by_username_changes_the_password_and_revokes_tokens(): void
    {
        Notification::fake();
        $this->seed();
        $user = User::factory()->create(['username' => 'reset.myname', 'password' => 'A test passphrase']);
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'student')->value('id')]);
        $token = $this->postJson(route('api.login'), ['login' => $user->email, 'password' => 'A test passphrase'])->assertOk()->json('token');
        $this->post(route('password.email'), ['login' => 'reset.myname'])->assertRedirectToRoute('password.request');
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $data = [
            'email' => $user->email, 'token' => $notification->token,
            'password' => '410582', 'password_confirmation' => '410582',
        ];
        $this->post(route('password.update'), $data)->assertRedirectToRoute('login');
        $this->assertTrue(Hash::check($data['password'], $user->refresh()->password));
        $this->withToken($token)->getJson(route('api.me'))->assertUnauthorized();
        $this->postJson(route('password.update'), $data)->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_email_otp_is_session_bound_and_single_use_and_revokes_old_tokens(): void
    {
        $this->seed();
        $user = User::factory()->create(['preferred_locale' => 'en', 'password' => 'A test passphrase']);
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'student')->value('id')]);
        $token = $this->postJson('/api/login', ['login' => $user->email, 'password' => 'A test passphrase'])->assertOk()->json('token');
        $this->get(route('password.request'))->assertOk()->assertSee(route('password.code.send'));
        $this->post(route('password.code.send'), ['login' => $user->email])->assertRedirectToRoute('password.code.form');
        $this->get(route('password.code.form'))->assertOk()->assertSee('autocomplete="one-time-code"', false);
        $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('Suchana password reset code', $mail->getSubject());
        preg_match('/\b([0-9]{6})\b/', $mail->getTextBody(), $match);
        $code = $match[1];
        $challenge = session('password_code_challenge');
        $this->assertNotSame($code, DB::table('password_recovery_codes')->value('code_digest'));
        $data = ['code' => $code, 'password' => '675028', 'password_confirmation' => '675028'];
        $this->withSession(['password_code_challenge' => str_repeat('a', 64)])->postJson(route('password.code.verify'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->withSession(['password_code_challenge' => $challenge])->postJson(route('password.code.verify'),
            array_replace($data, ['code' => $code === '111111' ? '222222' : '111111']))
            ->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertDatabaseHas('password_recovery_codes', ['user_id' => $user->id, 'attempts' => 1]);
        $this->post(route('password.code.verify'), $data)->assertRedirectToRoute('login');
        $this->assertDatabaseEmpty('password_recovery_codes');
        $this->assertTrue(Hash::check($data['password'], $user->refresh()->password));
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
        $this->withSession(['password_code_challenge' => $challenge])->postJson(route('password.code.verify'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_office_accounts_keep_the_longer_password_requirement_in_both_recovery_flows(): void
    {
        Notification::fake();
        $this->seed();
        $user = User::factory()->create(['password' => 'An existing office password']);
        $roles = DB::table('roles')->whereIn('code', ['admin', 'student'])->pluck('id');
        DB::table('role_user')->insert($roles->map(fn (int $roleId): array => ['user_id' => $user->id, 'role_id' => $roleId])->all());
        $shortPassword = ['password' => '840621', 'password_confirmation' => '840621'];

        $this->post(route('password.email'), ['login' => $user->email])->assertRedirectToRoute('password.request');
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $this->postJson(route('password.update'), $shortPassword + ['email' => $user->email, 'token' => $notification->token])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->post(route('password.code.send'), ['login' => $user->email])->assertRedirectToRoute('password.code.form');
        $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        preg_match('/\b([0-9]{6})\b/', $mail->getTextBody(), $match);
        $this->postJson(route('password.code.verify'), $shortPassword + ['code' => $match[1]])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertTrue(Hash::check('An existing office password', $user->refresh()->password));
    }

    public function test_expired_email_code_does_not_change_password(): void
    {
        $user = User::factory()->create(['preferred_locale' => 'en', 'password' => 'A test passphrase']);
        $this->post(route('password.code.send'), ['login' => $user->email])->assertRedirectToRoute('password.code.form');
        $mail = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        preg_match('/\b([0-9]{6})\b/', $mail->getTextBody(), $match);
        $this->travel(11)->minutes();
        $this->postJson(route('password.code.verify'), [
            'code' => $match[1], 'password' => 'A new passphrase', 'password_confirmation' => 'A new passphrase',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->assertTrue(Hash::check('A test passphrase', $user->refresh()->password));
    }

    public function test_student_token_has_expiry_and_can_be_revoked_without_staff_access(): void
    {
        $account = User::factory()->create(['password' => 'A test passphrase']);
        $credentials = ['login' => $account->email, 'password' => 'A test passphrase'];
        $token = $this->postJson(route('api.login'), $credentials)->assertOk()->assertJsonPath('token_type', 'Bearer')->json('token');
        $this->assertDatabaseHas('account_api_tokens', ['token_digest' => hash('sha256', $token), 'scope' => 'web']);
        $this->withToken($token)->getJson(route('api.me'))->assertOk()->assertJsonPath('user.id', $account->id);
        $this->getJson(route('api.office.stats'))->assertForbidden();
        $this->deleteJson(route('api.token.revoke'))->assertNoContent();
        $this->getJson(route('api.me'))->assertUnauthorized();

        $token = $this->postJson(route('api.login'), $credentials)->assertOk()->json('token');
        $this->travel(25)->hours();
        $this->withToken($token)->getJson(route('api.me'))->assertUnauthorized();
    }
}
