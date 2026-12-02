<?php

namespace App\Support;

use App\Models\Application;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use stdClass;

class ApplicationPayments
{
    public const array Open = ['creating', 'pending', 'verifying', 'mismatch'];

    public const array States = ['creating', 'pending', 'verifying', 'mismatch', 'paid', 'failed', 'cancelled'];

    public function __construct(private MerchantGateway $gateway, private EbtDrafts $drafts, private AccountAccess $access, private CommunicationOutbox $outbox) {}

    public function summary(Application $application): array
    {
        $offering = DB::table('admission_offerings')->find($application->admission_offering_id);

        return [
            'timing' => $application->admission_snapshot['payment_timing'] ?? $offering->payment_timing,
            'instructions_bn' => $application->admission_snapshot['payment_instructions_bn'] ?? $offering->payment_instructions_bn,
            'instructions_en' => $application->admission_snapshot['payment_instructions_en'] ?? $offering->payment_instructions_en,
            'ready' => $this->payable($application, $offering),
            'attempt' => DB::table('payment_attempts')->where('application_id', $application->id)->latest('id')->first(),
            'receipt' => DB::table('payment_receipts')->where('application_id', $application->id)->first(),
            'providers' => DB::table('merchant_payment_profiles')->where('enabled', true)
                ->whereIn('environment', self::environments())
                ->pluck('environment', 'provider')->all(),
        ];
    }

    public static function liveEnabled(): bool
    {
        return config('services.suchana_payments.allow_live') && str_starts_with(config('app.url'), 'https://');
    }

    /** @return list<string> */
    public static function environments(): array
    {
        return array_keys(array_filter(['sandbox' => ! app()->isProduction(), 'live' => self::liveEnabled()]));
    }

    public function begin(User $actor, int $application, string $provider): ?stdClass
    {
        [$attempt, $created] = DB::transaction(function () use ($application, $actor, $provider): array {
            $draft = $this->drafts->owned($application, $actor, lock: true);
            $offering = DB::table('admission_offerings')->find($draft->admission_offering_id);
            if ($draft->fee_minor === 0 && $draft->submitted_at) {
                return [null, false];
            }
            if (! $this->payable($draft, $offering)) {
                throw ValidationException::withMessages(['provider' => __('payments.not_due')]);
            }
            $paid = DB::table('payment_receipts')->where('application_id', $application)->value('payment_attempt_id');
            if ($paid) {
                return [DB::table('payment_attempts')->find($paid), false];
            }
            $existing = DB::table('payment_attempts')->where('application_id', $application)->whereIn('status', [...self::Open, 'paid'])->latest('id')->first();
            if ($existing) {
                return [$existing, false];
            }
            $profile = DB::table('merchant_payment_profiles')->where('provider', $provider)->where('enabled', true)
                ->whereIn('environment', self::environments())->latest('id')->first();
            if (! $profile) {
                throw ValidationException::withMessages(['provider' => __('payments.unavailable')]);
            }

            $id = DB::table('payment_attempts')->insertGetId([
                'application_id' => $application, 'checkout_key' => (string) Str::uuid(), 'provider' => $provider,
                'environment' => $profile->environment, 'merchant_payment_profile_id' => $profile->id,
                'merchant_reference' => 'ST'.strtoupper(bin2hex(random_bytes(9))), 'amount_minor' => $draft->fee_minor,
                'currency' => $draft->currency, 'status' => 'creating', 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->access->audit('payment.started', $actor, resource: 'payment_attempts', resourceId: $id);

            return [DB::table('payment_attempts')->find($id), true];
        }, 5);
        if (! $created) {
            return $attempt;
        }

        $callback = rtrim(config('app.url'), '/').route('payments.return', ['provider' => $provider], absolute: false);
        try {
            $checkout = $this->gateway->start($attempt, $this->credentials($attempt), $callback, function (string $id) use ($attempt): void {
                DB::table('payment_attempts')->where('id', $attempt->id)->whereNull('gateway_reference')->update(['gateway_reference' => $id, 'updated_at' => now()]);
            });
        } catch (ConnectionException|RuntimeException|DecryptException|UniqueConstraintViolationException) {
            $checkout = null;
        }
        DB::table('payment_attempts')->where('id', $attempt->id)->where('status', 'creating')->update([
            'checkout_url' => $checkout, 'status' => $checkout ? 'pending' : 'verifying', 'updated_at' => now(),
        ]);

        return DB::table('payment_attempts')->find($attempt->id);
    }

    public function receipt(User $actor, int $application): stdClass
    {
        $this->drafts->owned($application, $actor);

        return DB::table('payment_receipts')->where('payment_receipts.application_id', $application)
            ->join('payment_attempts', 'payment_attempts.id', '=', 'payment_receipts.payment_attempt_id')
            ->first(['payment_receipts.*', 'payment_attempts.provider', 'payment_attempts.environment', 'payment_attempts.transaction_reference', 'payment_attempts.merchant_reference']) ?? abort(404);
    }

    public function reconcile(int $id, bool $callbackSuccess = false, ?string $candidate = null): stdClass
    {
        $attempt = DB::table('payment_attempts')->find($id) ?? abort(404);
        if ($attempt->status === 'paid' || ! in_array($attempt->environment, self::environments(), true)) {
            return $attempt;
        }
        if ($candidate && $attempt->gateway_reference === null) {
            $attempt->gateway_reference = $candidate;
        }
        if (! $attempt->gateway_reference) {
            return $attempt;
        }

        try {
            $credentials = $this->credentials($attempt);
            $result = $this->gateway->verify($attempt, $credentials);
            if ($callbackSuccess && $attempt->provider === 'bkash' && $result['state'] === 'verifying'
                && DB::table('payment_attempts')->where('id', $id)->whereNull('execute_started_at')
                    ->whereIn('status', self::Open)->where('gateway_reference', $attempt->gateway_reference)
                    ->update(['execute_started_at' => now()]) === 1) {
                try {
                    $result = $this->gateway->verify($attempt, $credentials, execute: true);
                } catch (ConnectionException|RuntimeException) {
                    $result = $this->gateway->verify($attempt, $credentials);
                }
            }
        } catch (ConnectionException|RuntimeException|DecryptException) {
            $result = ['state' => 'verifying'];
        }
        if (($result['state'] ?? null) === 'paid') {
            $merchant = $credentials[$attempt->provider === 'bkash' ? 'app_key' : 'merchant_id'];
            if (($result['reference'] ?? null) !== $attempt->gateway_reference
                || ($result['merchant'] ?? null) !== $merchant
                || ($result['order'] ?? null) !== $attempt->merchant_reference
                || ! in_array($result['currency'] ?? null, $attempt->provider === 'nagad' ? ['050', 'BDT'] : [$attempt->currency], true)
                || MerchantGateway::verifiedAmount($result['amount'] ?? null) !== $attempt->amount_minor
                || MerchantGateway::reference($result['transaction'] ?? null) === null) {
                $result = ['state' => 'mismatch'];
            }
        }
        if ($candidate && $result['state'] !== 'paid' && ! DB::table('payment_attempts')->where('id', $id)->where('gateway_reference', $candidate)->exists()) {
            throw ValidationException::withMessages(['gateway_reference' => __('payments.unmatched')]);
        }

        try {
            return $this->record($attempt, $result);
        } catch (UniqueConstraintViolationException) {
            return $this->record($attempt, ['state' => 'mismatch']);
        }
    }

    public function queued(): int
    {
        $ids = DB::table('payment_attempts')->whereIn('status', self::Open)->whereNotNull('gateway_reference')
            ->whereIn('environment', self::environments())
            ->where(fn ($query) => $query->whereNull('checked_at')->orWhere('checked_at', '<', now()->subMinutes(3)))
            ->orderBy('checked_at')->orderBy('id')->limit(5)->pluck('id');
        foreach ($ids as $id) {
            $this->reconcile($id);
        }

        return $ids->count();
    }

    private function record(stdClass $original, array $result): stdClass
    {
        return DB::transaction(function () use ($original, $result): stdClass {
            $application = Application::query()->lockForUpdate()->findOrFail($original->application_id);
            $query = DB::table('payment_attempts')->where('id', $original->id);
            $current = (clone $query)->lockForUpdate()->first();
            if ($current->status === 'paid') {
                return $current;
            }
            $state = $result['state'];
            $values = ['checked_at' => now(), 'updated_at' => now()];
            if ($current->status === 'mismatch' && $state !== 'paid') {
                $state = 'mismatch';
            }
            if ($state === 'paid') {
                if ($current->gateway_reference !== null && $current->gateway_reference !== $original->gateway_reference) {
                    return $current;
                }
                $receipt = DB::table('payment_receipts')->where('application_id', $current->application_id)->first();
                if ($receipt) {
                    $state = 'mismatch';
                } else {
                    $values += [
                        'gateway_reference' => $original->gateway_reference, 'transaction_reference' => $result['transaction'],
                        'checkout_url' => null, 'verified_at' => now(),
                    ];
                    $receiptNumber = 'RC-'.strtoupper(bin2hex(random_bytes(12)));
                    DB::table('payment_receipts')->insert([
                        'application_id' => $current->application_id, 'payment_attempt_id' => $current->id,
                        'receipt_number' => $receiptNumber, 'amount_minor' => $current->amount_minor,
                        'currency' => $current->currency, 'issued_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $applicant = User::query()->where('is_active', true)->find($application->applicant_id);
                    if ($applicant) {
                        $this->outbox->forUser('payment_received', 'payment-receipt:'.$current->id, $applicant, [
                            'reference' => $receiptNumber, 'link' => route('account.ebt.payments.receipt', $application->id),
                        ]);
                    }
                }
            }
            if ($state === 'verifying' && in_array($current->status, ['failed', 'cancelled', 'mismatch'], true)) {
                $state = $current->status;
            }
            if ($state === 'verifying' && $current->status === 'pending' && $current->checkout_url && ! $current->execute_started_at) {
                $state = 'pending';
            }
            if (in_array($state, ['failed', 'cancelled', 'mismatch'], true)) {
                $values['checkout_url'] = null;
            }
            $query->update($values + ['status' => $state]);
            DB::table('payment_events')->insertOrIgnore([
                'payment_attempt_id' => $current->id, 'provider' => $current->provider, 'environment' => $current->environment,
                'event_reference' => hash('sha256', $current->checkout_key.'|'.$state),
                'processing_status' => $state, 'created_at' => now(), 'updated_at' => now(), 'processed_at' => now(),
            ]);

            return $query->first();
        }, 5);
    }

    private function payable(Application $draft, stdClass $offering): bool
    {
        $status = AdmissionWorkflow::status($draft->status);
        $timing = $draft->admission_snapshot['payment_timing'] ?? $offering->payment_timing;

        return $draft->submitted_at !== null && $draft->fee_minor > 0 && $draft->currency === 'BDT'
            && in_array($status, ['pending', 'verified', 'approved', 'waitlist'], true)
            && ($timing !== 'after_approval' || $status === 'approved');
    }

    private function credentials(stdClass $attempt): array
    {
        $profile = DB::table('merchant_payment_profiles')->where('provider', $attempt->provider)->where('environment', $attempt->environment)
            ->find($attempt->merchant_payment_profile_id);
        if (! $profile) {
            throw new RuntimeException('Merchant profile unavailable.');
        }

        return json_decode(Crypt::decryptString($profile->encrypted_credentials), true, flags: JSON_THROW_ON_ERROR);
    }
}
