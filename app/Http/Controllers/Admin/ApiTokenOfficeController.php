<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountApiTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ApiTokenOfficeController extends Controller
{
    public function __construct(private AccountApiTokens $tokens) {}

    public function index(Request $request): View
    {
        return $this->page($request);
    }

    public function store(Request $request): View
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:80'], 'hours' => ['required', 'integer', 'between:1,24'],
            'abilities' => ['required', 'array', 'max:2'],
            'abilities.*' => ['required', 'distinct', Rule::in(AccountApiTokens::OfficeAbilities)],
            'current_password' => ['required', 'string', 'max:255'],
        ]);
        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }
        foreach ($data['abilities'] as $ability) {
            abort_unless($this->tokens->allows($request->user(), $ability), 403);
        }
        $secret = $this->tokens->issue($request->user(), true, now()->addHours((int) $data['hours']), $data['label'], $data['abilities']);

        return $this->page($request, $secret);
    }

    public function destroy(Request $request, int $token): RedirectResponse
    {
        $this->tokens->revoke($request->user(), $token);

        return to_route('office.api-tokens.index')->with('success', __('api_contract.revoked'));
    }

    private function page(Request $request, ?string $secret = null): View
    {
        $tokens = DB::table('account_api_tokens')->where('user_id', $request->user()->id)->latest('id')
            ->paginate(20, ['id', 'label', 'scope', 'abilities', 'expires_at', 'last_used_at', 'revoked_at']);
        $abilities = array_values(array_filter(AccountApiTokens::OfficeAbilities, fn ($ability) => $this->tokens->allows($request->user(), $ability)));

        return view('accounts.api-tokens', compact('tokens', 'abilities', 'secret'));
    }
}
