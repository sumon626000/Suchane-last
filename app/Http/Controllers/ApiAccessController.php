<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\AccountAccess;
use App\Support\AccountApiTokens;
use App\Support\LocalizedValues;
use App\Support\OfficeTotp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ApiAccessController extends Controller
{
    public function __construct(private AccountAccess $access, private OfficeTotp $totp, private AccountApiTokens $tokens) {}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:254'],
            'password' => ['required', 'string', 'max:160'],
            'mfa_code' => ['nullable', 'string', 'max:6'],
        ]);
        $user = $this->access->authenticate($data['login'], $data['password']);
        abort_unless($user, 401, __('auth.failed'));
        $office = $this->access->officeEligible($user);
        if ($office && ! $user->office_mfa_secret) {
            return response()->json(['code' => 'MFA_ENROLLMENT_REQUIRED', 'message' => __('accounts.api_setup')], 403);
        }
        if ($office && ! $this->totp->verify($user, LocalizedValues::normalizeDigits($data['mfa_code'] ?? ''), allowRecovery: false)) {
            return response()->json(['code' => 'MFA_REQUIRED', 'message' => __('accounts.invalid_code')], 422);
        }

        $expires = now()->addHours($office ? 4 : 24);
        $token = $this->tokens->issue($user, $office, $expires, 'API login', AccountApiTokens::OfficeAbilities);

        return response()->json([
            'token' => $token, 'token_type' => 'Bearer', 'expires_at' => $expires->toAtomString(),
            'user' => $this->identity($user),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->identity($request->user())]);
    }

    public function revoke(Request $request): Response
    {
        $this->tokens->revoke($request->user(), $request->attributes->get('account_token_id'));

        return response()->noContent();
    }

    public function stats(Request $request): JsonResponse
    {
        $totals = $this->access->officeSummary($request->user(), submittedOnly: true);
        abort_unless($totals !== null, 403);

        return response()->json($totals);
    }

    /** @return array{id:int, name:string, role:string} */
    private function identity(User $user): array
    {
        $role = match (true) {
            $this->access->hasGlobalRole($user, 'admin') => 'admin',
            $this->access->officeEligible($user) => 'staff',
            $this->access->hasGlobalRole($user, 'trainer') => 'trainer',
            default => 'student',
        };

        return ['id' => $user->id, 'name' => $user->name, 'role' => $role];
    }
}
