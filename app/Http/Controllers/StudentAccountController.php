<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountAccess;
use App\Support\CommunicationOutbox;
use App\Support\SiteLanguage;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentAccountController extends Controller
{
    public function __construct(private AccountAccess $access) {}

    public function loginForm(): View
    {
        return view('accounts.form', ['screen' => 'login']);
    }

    public function registerForm(): View
    {
        $branches = DB::table('branches')->where('is_active', true)->orderBy('position')->orderBy('id')->get(['id', 'name_bn', 'name_en']);

        return view('accounts.form', ['screen' => 'register', 'branches' => $branches]);
    }

    public function register(Request $request): RedirectResponse
    {
        $request->merge([
            'username' => is_string($request->input('username')) ? strtolower(trim($request->input('username'))) : null,
            'email' => is_string($request->input('email')) ? strtolower(trim($request->input('email'))) : null,
            'mobile' => is_string($request->input('mobile')) ? $this->access->mobile($request->input('mobile')) : null,
        ]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:254', Rule::unique('users')],
            'username' => ['required', 'string', 'regex:/^[a-z][a-z0-9._-]{2,39}$/D', Rule::unique('users')],
            'mobile' => ['required', 'regex:/^01[3-9]\d{8}$/D', Rule::unique('users')],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
            'password' => ['required', 'confirmed', Password::min(AccountAccess::StudentPasswordMinimum)->max(72)],
        ]);

        try {
            $user = DB::transaction(function () use ($data): User {
                $branch = $data['branch_id'] ?? null;
                if ($branch && ! DB::table('branches')->where('id', $branch)->where('is_active', true)->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['branch_id' => __('accounts.branch_unavailable')]);
                }
                $user = User::create([
                    'name' => $data['name'], 'email' => $data['email'], 'username' => $data['username'], 'mobile' => $data['mobile'],
                    'password' => $data['password'], 'preferred_locale' => app()->getLocale(),
                ]);
                $user->forceFill(['primary_branch_id' => $branch])->save();
                DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'student')->value('id')]);
                $this->access->audit('account.registered', $user, $user);
                app(CommunicationOutbox::class)->forUser('registered', 'registration:'.$user->id, $user, ['link' => route('account.dashboard')]);

                return $user->refresh();
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('accounts.duplicate_account')]);
        }

        return $this->startSession($request, $user);
    }

    public function login(Request $request): RedirectResponse
    {
        try {
            $data = $request->validate([
                'login' => ['required', 'string', 'max:254'],
                'password' => ['required', 'string', 'max:160'],
                'remember' => ['nullable', 'boolean'],
            ]);
            $user = $this->access->authenticate($data['login'], $data['password']);
            if (! $user || $this->access->officeEligible($user)) {
                throw ValidationException::withMessages(['login' => __('auth.failed')]);
            }
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('login'));
        }

        $this->access->audit('account.login', $user, $user);

        return $this->startSession($request, $user, $request->boolean('remember'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->forget(['web_auth_version', 'admission_selection', 'attendance_scan', 'resume_student_admission']);
        $request->session()->regenerate(true);

        return to_route('home');
    }

    public function show(Request $request): View
    {
        $account = $request->user();
        $primaryBranch = $account->primary_branch_id ? DB::table('branches')->find($account->primary_branch_id) : null;

        return view('accounts.profile', [
            'account' => $account, 'primaryBranch' => $primaryBranch, 'showCourseSelection' => $this->access->hasGlobalRole($account, 'student'),
            'showTrainerPanel' => $this->access->hasGlobalRole($account, 'trainer'), 'passwordMinimum' => $this->access->passwordMinimum($account),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (is_string($request->input('email'))) {
            $request->merge(['email' => strtolower(trim($request->input('email')))]);
        }
        if (is_string($request->input('mobile'))) {
            $request->merge(['mobile' => $this->access->mobile($request->input('mobile'))]);
        }
        $photoField = $request->hasFile('photo') || ! $request->hasFile('photo_file') ? 'photo' : 'photo_file';
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'email' => ['sometimes', 'required', 'email', 'max:254', Rule::unique('users')->ignore($user)],
            'mobile' => ['sometimes', 'nullable', 'regex:/^01[3-9]\d{8}$/D', Rule::unique('users')->ignore($user)],
            'current_password' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'confirmed', Password::min($this->access->passwordMinimum($user))->max(72)],
            $photoField => ['nullable', 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048', 'dimensions:max_width=2400,max_height=2400'],
        ]);
        $path = $request->file($photoField)?->store('account-photos', 'local');
        if ($path === false) {
            throw ValidationException::withMessages(['photo' => __('accounts.photo_failed')]);
        }

        try {
            [$oldPhoto, $credentialsChanged] = DB::transaction(function () use ($data, $path, $user): array {
                $account = User::query()->lockForUpdate()->findOrFail($user->id);
                abort_unless($account->is_active && $account->auth_version === $user->auth_version, 403);
                $previous = $account->profile_photo_path;
                $changes = ['name' => $data['name'], 'profile_photo_path' => $path ?? $previous];
                $emailChanged = isset($data['email']) && $data['email'] !== $account->email;
                $mobileChanged = array_key_exists('mobile', $data) && $data['mobile'] !== $account->mobile;
                $credentialsChanged = $emailChanged || $mobileChanged || isset($data['password']);
                if ($credentialsChanged && ! Hash::check($data['current_password'] ?? '', $account->password)) {
                    throw ValidationException::withMessages(['current_password' => __('auth.password')]);
                }
                if ($emailChanged) {
                    $changes += ['email' => $data['email'], 'email_verified_at' => null];
                }
                if ($mobileChanged) {
                    $changes['mobile'] = $data['mobile'];
                }
                if (isset($data['password'])) {
                    $changes['password'] = $data['password'];
                }
                $account->forceFill($changes)->save();
                if ($credentialsChanged) {
                    $this->access->revokeCredentials($account);
                    DB::table('password_reset_tokens')->whereIn('email', [$user->email, $account->email])->delete();
                    $this->access->audit('account.profile_credentials_changed', $account, $account);
                }

                return [$previous, $credentialsChanged];
            });
        } catch (\Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['email' => __('accounts.duplicate_account')]);
            }

            throw $exception;
        }
        if ($path && $oldPhoto) {
            Storage::disk('local')->delete($oldPhoto);
        }
        $user->refresh();
        if ($credentialsChanged) {
            $request->session()->regenerate(true);
            $request->session()->put('web_auth_version', $user->auth_version);
        }

        return to_route('account.profile')->with('success', __('portal.saved'));
    }

    public function photo(Request $request): StreamedResponse
    {
        $path = $request->user()->profile_photo_path;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, headers: ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function startSession(Request $request, User $user, bool $remember = false): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate(true);
        $request->session()->forget('admission_selection');
        $request->session()->put('web_auth_version', $user->auth_version);
        $request->session()->put(SiteLanguage::SessionKey, $user->preferredLocale());
        $resumeAdmission = $request->session()->pull('resume_student_admission');

        if ($request->session()->has('attendance_scan') && $this->access->hasGlobalRole($user, 'student')) {
            return to_route('attendance.scan');
        }
        if ($this->access->hasGlobalRole($user, 'trainer')) {
            return to_route('attendance.trainer');
        }
        if ($this->access->hasGlobalRole($user, 'student')) {
            return to_route($resumeAdmission ? 'account.admission-selection' : 'account.dashboard');
        }

        return to_route('account.profile');
    }
}
