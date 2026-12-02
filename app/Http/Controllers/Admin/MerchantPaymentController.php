<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountAccess;
use App\Support\ApplicationPayments;
use App\Support\MerchantGateway;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MerchantPaymentController extends Controller
{
    public function __construct(private ApplicationPayments $payments, private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $attempts = $this->records($request)->paginate(25)->withQueryString();
        $profiles = DB::table('merchant_payment_profiles')->latest('id')
            ->get(['id', 'provider', 'environment', 'enabled'])->unique(fn ($profile) => $profile->provider.'|'.$profile->environment)
            ->keyBy(fn ($profile) => $profile->provider.'|'.$profile->environment);
        $live = ApplicationPayments::liveEnabled();
        $refunds = DB::table('payment_refunds')->whereIn('payment_attempt_id', $attempts->pluck('id'))->latest('id')->get()->groupBy('payment_attempt_id');

        return view('ebt.office-payments', compact('attempts', 'profiles', 'live', 'refunds'));
    }

    public function configure(Request $request, string $provider): RedirectResponse
    {
        $rules = [
            'environment' => ['required', 'in:sandbox,live'],
            'enabled' => ['required', 'boolean'],
            'credentials' => ['nullable', 'array:'.implode(',', MerchantGateway::CredentialFields[$provider])],
            'current_password' => ['required', 'string', 'max:255'],
        ];
        foreach (MerchantGateway::CredentialFields[$provider] as $field) {
            $rules['credentials.'.$field] = ['nullable', 'string', 'max:6000'];
        }
        $input = $request->validate($rules);
        $actor = $request->user();
        $this->reauthenticate($request, $input['current_password']);
        if ($input['enabled'] && ! in_array($input['environment'], ApplicationPayments::environments(), true)) {
            throw ValidationException::withMessages(['environment' => __('payments.'.$input['environment'].'_disabled')]);
        }

        DB::transaction(function () use ($actor, $provider, $input): void {
            DB::table('permissions')->where('code', 'payments.manage')->lockForUpdate()->first();
            $profiles = DB::table('merchant_payment_profiles')->where('provider', $provider);
            $prior = (clone $profiles)->where('environment', $input['environment'])->latest('id')->first();
            $credentials = array_filter($input['credentials'] ?? [], fn ($field) => $field !== null);
            if ($credentials !== []) {
                $this->validateCredentials($provider, $credentials);
            }
            if ($input['enabled'] && $credentials === [] && ! $prior) {
                throw ValidationException::withMessages(['credentials' => __('payments.credentials_required')]);
            }
            if ($credentials !== [] || $input['enabled']) {
                $profiles->where('enabled', true)
                    ->when(! $input['enabled'], fn ($query) => $query->where('environment', $input['environment']))
                    ->update(['enabled' => false, 'updated_at' => now()]);
                DB::table('merchant_payment_profiles')->insert([
                    'provider' => $provider, 'environment' => $input['environment'], 'enabled' => (bool) $input['enabled'],
                    'encrypted_credentials' => $credentials === [] ? $prior->encrypted_credentials : Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            } else {
                $profiles->where('environment', $input['environment'])->update(['enabled' => false, 'updated_at' => now()]);
            }
            $this->access->audit('payment.configuration_saved', $actor, resource: 'merchant_payment_profiles');
        }, 5);

        return to_route('office.payments.index')->with('success', __('payments.saved'));
    }

    public function reconcile(Request $request, int $attempt): RedirectResponse
    {
        $data = $request->validate(['gateway_reference' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{4,120}$/D']]);
        $this->payments->reconcile($attempt, candidate: $data['gateway_reference'] ?? null);
        $this->access->audit('payment.reconciled', $request->user(), resource: 'payment_attempts', resourceId: $attempt);

        return to_route('office.payments.index')->with('success', __('payments.checked'));
    }

    public function refund(Request $request, int $attempt): RedirectResponse
    {
        $data = $request->validate([
            'refund_reference' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{4,120}$/D'],
            'refund_amount' => ['required', 'string', 'regex:/^\d{1,10}(?:\.\d{1,2})?$/D'],
            'current_password' => ['required', 'string', 'max:255'],
            'confirm_refund' => ['accepted'],
        ]);
        $this->reauthenticate($request, $data['current_password']);
        DB::transaction(function () use ($request, $attempt, $data): void {
            $record = DB::table('payment_attempts')->where('status', 'paid')->lockForUpdate()->find($attempt);
            abort_unless($record, 404);
            $previous = DB::table('payment_refunds')->where('payment_attempt_id', $attempt);
            if ((clone $previous)->where('provider_reference', $data['refund_reference'])->exists()) {
                return;
            }
            $amount = MerchantGateway::verifiedAmount($data['refund_amount']);
            $available = $record->amount_minor - (clone $previous)->where('status', 'recorded')->sum('amount_minor');
            if ($amount === null || $amount < 1 || $amount > $available) {
                throw ValidationException::withMessages(['refund_amount' => __('payments.refund_amount_error')]);
            }
            $id = DB::table('payment_refunds')->insertGetId([
                'payment_attempt_id' => $attempt, 'requested_by' => $request->user()->id, 'refund_key' => (string) Str::uuid(),
                'provider_reference' => $data['refund_reference'], 'amount_minor' => $amount, 'currency' => $record->currency,
                'status' => 'recorded', 'settled_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->access->audit('payment.refund_recorded', $request->user(), resource: 'payment_refunds', resourceId: $id);
        }, 5);

        return to_route('office.payments.index')->with('success', __('payments.refund_saved'));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->records($request);
        $this->access->audit('payment.exported', $request->user(), resource: 'payment_attempts');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, __('payments.export_columns'), escape: '');
            foreach ($query->cursor() as $row) {
                fputcsv($stream, [$row->merchant_reference, __('payments.'.$row->provider), $row->environment,
                    __('payments.'.$row->status), MerchantGateway::amount($row->amount_minor), $row->currency, $row->verified_at], escape: '');
            }
            fclose($stream);
        }, 'merchant-payments.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function records(Request $request): Builder
    {
        $data = $request->validate([
            'provider' => ['nullable', Rule::in(MerchantGateway::Providers)],
            'status' => ['nullable', Rule::in(ApplicationPayments::States)],
            'environment' => ['nullable', 'in:sandbox,live'],
            'reference' => ['nullable', 'string', 'regex:/^[A-Za-z0-9-]{1,48}$/D'],
        ]);

        return DB::table('payment_attempts')->join('applications', 'applications.id', '=', 'payment_attempts.application_id')
            ->when(isset($data['provider']), fn ($query) => $query->where('provider', $data['provider']))
            ->when(isset($data['status']), fn ($query) => $query->where('payment_attempts.status', $data['status']))
            ->when(isset($data['environment']), fn ($query) => $query->where('environment', $data['environment']))
            ->when(isset($data['reference']), fn ($query) => $query->where('merchant_reference', strtoupper($data['reference'])))
            ->latest('payment_attempts.id')->select(['payment_attempts.*', 'applications.tracking_number']);
    }

    private function reauthenticate(Request $request, string $password): void
    {
        if (! Hash::check($password, $request->user()->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }
    }

    private function validateCredentials(string $provider, array $credentials): void
    {
        if (array_diff(MerchantGateway::CredentialFields[$provider], array_keys($credentials)) !== []
            || ($provider === 'nagad' && (
                ! preg_match('/^[0-9]{5,32}$/D', $credentials['merchant_id'])
                || ! filter_var($credentials['server_ipv4'], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
                || ! openssl_pkey_get_private($credentials['merchant_private_key'])
                || ! openssl_pkey_get_public($credentials['gateway_public_key'])
            ))
            || ($provider === 'bkash' && array_filter($credentials, fn (string $value): bool => preg_match('/[\r\n\x00]/', $value) === 1 || strlen($value) > 256))) {
            throw ValidationException::withMessages(['credentials' => __('payments.credentials_required')]);
        }
    }
}
