<?php

namespace App\Support;

use Closure;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use stdClass;

class MerchantGateway
{
    public const array Providers = ['bkash', 'nagad'];

    public const array CredentialFields = [
        'bkash' => ['app_key', 'app_secret', 'username', 'password'],
        'nagad' => ['merchant_id', 'gateway_public_key', 'merchant_private_key', 'server_ipv4'],
    ];

    public function start(stdClass $attempt, array $credentials, string $callback, Closure $storeReference): ?string
    {
        return match ($attempt->provider) {
            'bkash' => $this->startBkash($attempt, $credentials, $callback, $storeReference),
            'nagad' => $this->startNagad($attempt, $credentials, $callback, $storeReference),
        };
    }

    /** @return array{state:string, reference?:string, order?:string, amount?:mixed, currency?:mixed, merchant?:mixed, transaction?:string} */
    public function verify(stdClass $attempt, array $credentials, bool $execute = false): array
    {
        $base = $this->base($attempt);
        if ($attempt->provider === 'bkash') {
            $client = $this->bkash($base, $credentials);
            $reply = $client->post($base.($execute ? '/checkout/execute' : '/checkout/payment/status'), ['paymentID' => $attempt->gateway_reference]);
            $data = $reply->successful() ? $reply->json() : null;
            if (! is_array($data) || ($data['paymentID'] ?? null) !== $attempt->gateway_reference) {
                return ['state' => 'verifying'];
            }
            $status = $data['transactionStatus'] ?? null;
            if ($status === 'Completed' && (string) ($data['statusCode'] ?? '') === '0000') {
                return ['state' => 'paid', 'reference' => $data['paymentID'], 'order' => $data['merchantInvoiceNumber'] ?? '',
                    'amount' => $data['amount'] ?? null, 'currency' => $data['currency'] ?? null,
                    'merchant' => $credentials['app_key'], 'transaction' => $data['trxID'] ?? ''];
            }

            return ['state' => match ($status) {
                'Cancelled', 'Canceled', 'Expired' => 'cancelled',
                'Failed' => 'failed',
                default => 'verifying',
            }];
        }

        $response = $this->nagad($credentials)->get($base.'/verify/payment/'.rawurlencode($attempt->gateway_reference));
        $data = $response->successful() ? $response->json() : null;
        if (! is_array($data) || ($data['paymentRefId'] ?? null) !== $attempt->gateway_reference) {
            return ['state' => 'verifying'];
        }
        if (($data['orderId'] ?? null) !== $attempt->merchant_reference
            || ! isset($data['merchantId']) || (string) $data['merchantId'] !== $credentials['merchant_id']) {
            return ['state' => 'mismatch'];
        }
        $status = $data['status'] ?? null;
        if ($status === 'Success' && (string) ($data['statusCode'] ?? '') === '000') {
            return ['state' => 'paid', 'reference' => $data['paymentRefId'], 'order' => $data['orderId'],
                'amount' => $data['amount'] ?? null, 'currency' => $data['currencyCode'] ?? '050',
                'merchant' => (string) $data['merchantId'], 'transaction' => $data['issuerPaymentRefNo'] ?? ''];
        }

        return ['state' => match ($status) {
            'Cancelled', 'Canceled', 'Aborted', 'Expired' => 'cancelled',
            'Failed' => 'failed',
            default => 'verifying',
        }];
    }

    public static function amount(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function verifiedAmount(mixed $amount): ?int
    {
        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            return null;
        }
        $amount = (string) $amount;

        return preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $amount) ? AdmissionCatalogue::minorUnits($amount) : null;
    }

    public static function reference(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[A-Za-z0-9_-]{4,120}$/D', $value) ? $value : null;
    }

    private function startBkash(stdClass $attempt, array $credentials, string $callback, Closure $remember): ?string
    {
        $base = $this->base($attempt);
        $reply = $this->bkash($base, $credentials)->post($base.'/checkout/create', [
            'mode' => '0011', 'payerReference' => $attempt->merchant_reference, 'callbackURL' => $callback,
            'amount' => self::amount($attempt->amount_minor), 'currency' => 'BDT', 'intent' => 'sale',
            'merchantInvoiceNumber' => $attempt->merchant_reference,
        ]);
        $data = $reply->successful() ? $reply->json() : null;
        $id = is_array($data) ? self::reference($data['paymentID'] ?? null) : null;
        if ($id === null || (string) ($data['statusCode'] ?? '') !== '0000') {
            return null;
        }
        $remember($id);

        return $this->checkoutUrl($data['bkashURL'] ?? null, 'bkash');
    }

    private function startNagad(stdClass $attempt, array $credentials, string $callback, Closure $remember): ?string
    {
        $base = $this->base($attempt);
        $client = $this->nagad($credentials);
        $date = now('Asia/Dhaka')->format('YmdHis');
        $order = $attempt->merchant_reference;
        $merchant = $credentials['merchant_id'];
        $init = $client->post($base.'/check-out/initialize/'.rawurlencode($merchant).'/'.rawurlencode($order).'?locale=EN',
            ['dateTime' => $date] + $this->seal(['merchantId' => $merchant, 'datetime' => $date, 'orderId' => $order,
                'challenge' => strtoupper(bin2hex(random_bytes(16)))], $credentials));
        $response = $init->successful() ? $init->json() : null;
        if (! is_array($response) || ! is_string($response['sensitiveData'] ?? null) || ! is_string($response['signature'] ?? null)) {
            return null;
        }
        $ciphertext = base64_decode($response['sensitiveData'], true);
        $signature = base64_decode($response['signature'], true);
        if ($ciphertext === false || $signature === false
            || ! openssl_private_decrypt($ciphertext, $plain, $credentials['merchant_private_key'], OPENSSL_PKCS1_PADDING)
            || openssl_verify($plain, $signature, $credentials['gateway_public_key'], OPENSSL_ALGO_SHA256) !== 1) {
            return null;
        }
        $confirmation = json_decode($plain, true);
        $id = is_array($confirmation) ? self::reference($confirmation['paymentReferenceId'] ?? null) : null;
        $challenge = $confirmation['challenge'] ?? null;
        if (! $id || ! is_string($challenge) || strlen($challenge) > 64) {
            return null;
        }
        $remember($id);
        $checkout = $client->post($base.'/check-out/complete/'.rawurlencode($id),
            $this->seal(['merchantId' => $merchant, 'orderId' => $order, 'currencyCode' => '050',
                'amount' => self::amount($attempt->amount_minor), 'challenge' => $challenge], $credentials)
            + ['merchantCallbackURL' => $callback, 'additionalMerchantInfo' => ['order_no' => $order]]);
        $data = $checkout->successful() ? $checkout->json() : null;

        return is_array($data) && ($data['status'] ?? null) === 'Success'
            ? $this->checkoutUrl($data['callBackUrl'] ?? null, 'nagad') : null;
    }

    private function seal(array $data, array $credentials): array
    {
        $json = json_encode($data, JSON_THROW_ON_ERROR);
        if (! openssl_public_encrypt($json, $cipher, $credentials['gateway_public_key'], OPENSSL_PKCS1_PADDING)
            || ! openssl_sign($json, $signature, $credentials['merchant_private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Merchant checkout signing failed.');
        }

        return ['sensitiveData' => base64_encode($cipher), 'signature' => base64_encode($signature)];
    }

    private function bkash(string $base, array $credentials): PendingRequest
    {
        $grant = $this->http()->withHeaders(['username' => $credentials['username'], 'password' => $credentials['password']])
            ->post($base.'/checkout/token/grant', ['app_key' => $credentials['app_key'], 'app_secret' => $credentials['app_secret']]);
        $token = $grant->successful() ? $grant->json('id_token') : null;
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('Merchant authorization failed.');
        }

        return $this->http()->withHeaders(['Authorization' => $token, 'X-App-Key' => $credentials['app_key']]);
    }

    private function nagad(array $credentials): PendingRequest
    {
        return $this->http()->withHeaders([
            'X-KM-Api-Version' => 'v-0.2.0', 'X-KM-IP-V4' => $credentials['server_ipv4'], 'X-KM-Client-Type' => 'PC_WEB',
        ]);
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->asJson()->connectTimeout(5)->timeout(30)->withoutRedirecting();
    }

    private function base(stdClass $attempt): string
    {
        $sandbox = $attempt->environment === 'sandbox';

        return match ($attempt->provider) {
            'bkash' => $sandbox ? 'https://tokenized.sandbox.bka.sh/v1.2.0-beta/tokenized' : 'https://tokenized.pay.bka.sh/v1.2.0-beta/tokenized',
            'nagad' => $sandbox ? 'https://sandbox-ssl.mynagad.com/api/dfs' : 'https://api.mynagad.com/api/dfs',
        };
    }

    private function checkoutUrl(mixed $url, string $provider): ?string
    {
        $parts = is_string($url) && strlen($url) <= 1500 ? parse_url($url) : false;
        if (! $parts || ($parts['scheme'] ?? null) !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $host = strtolower($parts['host'] ?? '');
        $domains = $provider === 'bkash' ? ['bkash.com', 'bka.sh'] : ['mynagad.com'];
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return $url;
            }
        }

        return null;
    }
}
