<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MerchantPaymentTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_bkash_checkout_reconciles_once_and_issues_one_private_receipt(): void
    {
        $intake = $this->intake();
        $application = $this->payableApplication();
        $this->profile('bkash', $this->bkashCredentials());
        Http::preventStrayRequests();
        $invoice = null;
        Http::fake(function (Request $request) use (&$invoice) {
            if (str_ends_with($request->url(), '/token/grant')) {
                return Http::response(['id_token' => 'sandbox-token']);
            }
            if (str_ends_with($request->url(), '/checkout/create')) {
                $invoice = $request['merchantInvoiceNumber'];
                $this->assertSame('895.50', $request['amount']);

                return Http::response(['paymentID' => 'PGW-BKASH-1', 'statusCode' => '0000', 'bkashURL' => 'https://sandbox.payment.bkash.com/?paymentID=PGW-BKASH-1']);
            }
            if (str_ends_with($request->url(), '/checkout/payment/status')) {
                return Http::response(['paymentID' => 'PGW-BKASH-1', 'transactionStatus' => 'Initiated', 'statusCode' => '0000']);
            }
            if (str_ends_with($request->url(), '/checkout/execute')) {
                return Http::response(['paymentID' => 'PGW-BKASH-1', 'transactionStatus' => 'Completed', 'statusCode' => '0000',
                    'merchantInvoiceNumber' => $invoice, 'amount' => '895.50', 'currency' => 'BDT', 'trxID' => 'TRXN-B1']);
            }

            $this->fail('Unexpected payment endpoint.');
        });

        $start = route('account.ebt.payments.start', [$application->id, 'bkash']);
        $this->post($start, ['amount' => '1', 'currency' => 'USD'])->assertRedirect('https://sandbox.payment.bkash.com/?paymentID=PGW-BKASH-1');
        $this->post($start)->assertRedirect('https://sandbox.payment.bkash.com/?paymentID=PGW-BKASH-1');
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertDatabaseCount('payment_receipts', 0);
        $callback = route('payments.return', ['provider' => 'bkash', 'paymentID' => 'PGW-BKASH-1', 'status' => 'success']);
        $this->get($callback)->assertRedirect(route('account.ebt.preview', $application->id));
        $this->get($callback)->assertRedirect();
        $this->get(route('payments.return', ['provider' => 'bkash', 'paymentID' => 'PGW-BKASH-1', 'status' => 'cancel']))->assertRedirect();
        $this->assertDatabaseCount('payment_receipts', 1);
        $this->assertSame(1, DB::table('notification_deliveries')->where('event_code', 'payment_received')->where('status', 'queued')->count());
        $this->assertDatabaseCount('payment_events', 1);
        $this->assertDatabaseHas('payment_attempts', ['application_id' => $application->id, 'status' => 'paid', 'amount_minor' => 89550]);
        $this->assertSame('pending', $application->refresh()->status);
        $receipt = route('account.ebt.payments.receipt', $application->id);
        $this->get(route('account.dashboard'))->assertOk()->assertSee($receipt);
        $this->withSession(['preferred_language' => 'en'])->get($receipt)->assertOk()->assertSeeText('BDT 895.50')->assertSeeText('TRXN-B1');
        $other = $this->ebtStudent($intake['branch']);
        $this->actingAs($other, 'web')->withSession(['web_auth_version' => $other->auth_version])->get($receipt)->assertNotFound();
        Http::assertSentCount(6);
    }

    public function test_delayed_wrong_amount_callback_stays_unpaid_until_the_gateway_confirms_the_right_amount(): void
    {
        $this->intake();
        $application = $this->payableApplication();
        $this->profile('bkash', $this->bkashCredentials());
        $invoice = '';
        $state = 'wrong';
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use (&$invoice, &$state) {
            if (str_ends_with($request->url(), '/token/grant')) {
                return Http::response(['id_token' => 'sandbox-token']);
            }
            if (str_ends_with($request->url(), '/checkout/create')) {
                $invoice = $request['merchantInvoiceNumber'];

                return Http::response(['paymentID' => 'PGW-BKASH-2', 'statusCode' => '0000', 'bkashURL' => 'https://sandbox.payment.bkash.com/?id=2']);
            }
            if ($state === 'offline') {
                return Http::failedConnection();
            }
            if ($state === 'pending') {
                return Http::response(['paymentID' => 'PGW-BKASH-2', 'transactionStatus' => 'Initiated', 'statusCode' => '0000']);
            }

            return Http::response(['paymentID' => 'PGW-BKASH-2', 'transactionStatus' => 'Completed', 'statusCode' => '0000',
                'merchantInvoiceNumber' => $invoice, 'amount' => $state === 'wrong' ? '0.01' : '895.50', 'currency' => 'BDT', 'trxID' => 'TRXN-B2']);
        });
        $start = route('account.ebt.payments.start', [$application->id, 'bkash']);
        $this->post($start)->assertRedirect('https://sandbox.payment.bkash.com/?id=2');
        $callback = route('payments.return', ['provider' => 'bkash', 'paymentID' => 'PGW-BKASH-2', 'status' => 'success']);
        $this->get($callback)->assertRedirect();
        $this->assertDatabaseHas('payment_attempts', ['status' => 'mismatch']);
        $this->assertDatabaseCount('payment_receipts', 0);
        $state = 'offline';
        $this->get($callback)->assertRedirect();
        $this->post($start)->assertRedirect(route('account.ebt.preview', $application->id));
        $this->assertDatabaseCount('payment_attempts', 1);
        $this->assertDatabaseCount('payment_receipts', 0);
        $state = 'valid';
        DB::table('payment_attempts')->update(['checked_at' => now()->subMinutes(10)]);
        $this->artisan('payments:reconcile')->assertSuccessful();
        $this->assertDatabaseHas('payment_attempts', ['status' => 'paid']);
        $this->assertDatabaseCount('payment_receipts', 1);
    }

    public function test_nagad_signed_checkout_and_server_verification_handle_merchant_mismatch_and_duplicate_callbacks(): void
    {
        $this->intake();
        $application = $this->payableApplication();
        $configuration = tempnam(sys_get_temp_dir(), 'payment-openssl-');
        file_put_contents($configuration, "[req]\ndistinguished_name=example\n[example]\n");
        $keyOptions = ['config' => $configuration, 'private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA];
        try {
            $gateway = openssl_pkey_new($keyOptions);
            $merchant = openssl_pkey_new($keyOptions);
            $this->assertNotFalse($gateway);
            $this->assertNotFalse($merchant);
            $this->assertTrue(openssl_pkey_export($merchant, $privateMerchant, null, $keyOptions));
        } finally {
            unlink($configuration);
        }
        $publicGateway = openssl_pkey_get_details($gateway)['key'];
        $publicMerchant = openssl_pkey_get_details($merchant)['key'];
        $credentials = ['merchant_id' => '65123456', 'gateway_public_key' => $publicGateway, 'merchant_private_key' => $privateMerchant, 'server_ipv4' => '192.0.2.19'];
        $this->profile('nagad', $credentials);
        Http::preventStrayRequests();
        $order = '';
        $verification = 'wrong_merchant';
        Http::fake(function (Request $request) use ($gateway, $publicMerchant, &$order, &$verification) {
            if (str_contains($request->url(), '/check-out/initialize/')) {
                $this->assertTrue(openssl_private_decrypt(base64_decode($request['sensitiveData']), $plain, $gateway));
                $this->assertSame(1, openssl_verify($plain, base64_decode($request['signature']), $publicMerchant, OPENSSL_ALGO_SHA256));
                $order = json_decode($plain, true)['orderId'];
                $response = json_encode(['paymentReferenceId' => 'PGW-NAGAD-1', 'challenge' => 'TEST-CHALLENGE-1234'], JSON_THROW_ON_ERROR);
                openssl_public_encrypt($response, $cipher, $publicMerchant);
                openssl_sign($response, $signature, $gateway, OPENSSL_ALGO_SHA256);

                return Http::response(['sensitiveData' => base64_encode($cipher), 'signature' => base64_encode($signature)]);
            }
            if (str_contains($request->url(), '/check-out/complete/')) {
                $this->assertTrue(openssl_private_decrypt(base64_decode($request['sensitiveData']), $plain, $gateway));
                $this->assertSame('895.50', json_decode($plain, true)['amount']);

                return Http::response(['status' => 'Success', 'callBackUrl' => 'https://sandbox-ssl.mynagad.com/checkout/test']);
            }

            if ($verification === 'offline') {
                return Http::failedConnection();
            }

            return Http::response(['status' => 'Success', 'statusCode' => '000', 'paymentRefId' => 'PGW-NAGAD-1', 'orderId' => $order,
                'merchantId' => $verification === 'wrong_merchant' ? '11111111' : '65123456',
                'amount' => $verification === 'wrong_amount' ? '895.51' : '895.50', 'currencyCode' => '050', 'issuerPaymentRefNo' => 'TRXN-N1']);
        });
        $this->post(route('account.ebt.payments.start', [$application->id, 'nagad']))->assertRedirect('https://sandbox-ssl.mynagad.com/checkout/test');
        $callback = route('payments.return', ['provider' => 'nagad', 'payment_ref_id' => 'PGW-NAGAD-1', 'status' => 'Success']);
        $this->get($callback)->assertRedirect();
        $this->assertDatabaseHas('payment_attempts', ['provider' => 'nagad', 'status' => 'mismatch']);
        $this->assertDatabaseCount('payment_receipts', 0);
        $verification = 'wrong_amount';
        $this->get($callback)->assertRedirect();
        $this->assertDatabaseCount('payment_receipts', 0);
        $verification = 'offline';
        $this->get($callback)->assertRedirect();
        $this->assertDatabaseHas('payment_attempts', ['status' => 'mismatch']);
        $verification = 'valid';
        $this->get($callback)->assertRedirect();
        $this->get($callback)->assertRedirect();
        $this->assertDatabaseCount('payment_receipts', 1);
        $this->assertDatabaseHas('payment_attempts', ['provider' => 'nagad', 'status' => 'paid', 'transaction_reference' => 'TRXN-N1']);
        Http::assertSentCount(6);
    }

    public function test_free_course_and_after_approval_policy_do_not_create_early_payment_attempts(): void
    {
        $this->intake();
        $application = $this->payableApplication();
        Http::preventStrayRequests();
        $this->profile('bkash', $this->bkashCredentials());
        $route = route('account.ebt.payments.start', [$application->id, 'bkash']);
        $application->forceFill(['fee_minor' => 0])->save();
        $this->post($route)->assertRedirect(route('account.ebt.preview', $application->id));
        $this->withSession(['preferred_language' => 'en'])->get(route('account.ebt.preview', $application->id))
            ->assertOk()->assertSeeText('This application has no fee.');
        $snapshot = $application->admission_snapshot;
        $snapshot['payment_timing'] = 'after_approval';
        $application->forceFill(['fee_minor' => 89550, 'admission_snapshot' => $snapshot])->save();
        $this->postJson($route)->assertUnprocessable()->assertJsonValidationErrors('provider');
        $this->assertDatabaseCount('payment_attempts', 0);
        Http::assertNothingSent();
    }

    public function test_verified_admin_configures_masked_sandbox_credentials_and_live_control_stays_closed(): void
    {
        $this->intake();
        $this->asMerchantAdmin();
        $form = route('office.payments.configure', 'bkash');
        $data = ['credentials' => $this->bkashCredentials(), 'environment' => 'sandbox', 'enabled' => '1', 'current_password' => 'password'];
        $this->postJson($form, array_replace($data, ['current_password' => 'wrong']))->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson($form, array_replace($data, ['environment' => 'live']))->assertUnprocessable()->assertJsonValidationErrors('environment');
        $this->post($form, $data)->assertRedirect(route('office.payments.index'));
        $saved = DB::table('merchant_payment_profiles')->first();
        $this->assertStringNotContainsString('test-secret', $saved->encrypted_credentials);
        $this->assertSame($data['credentials'], json_decode(Crypt::decryptString($saved->encrypted_credentials), true));
        $this->get(route('office.payments.index'))->assertOk()->assertSeeText('Merchant credentials saved')->assertDontSee('test-secret');
        $this->get(route('office.payments.export', ['provider' => 'bkash']))->assertDownload('merchant-payments.csv');
    }

    public function test_gateway_cancellation_allows_new_checkout_but_a_browser_claim_cannot_mark_it_paid(): void
    {
        $this->intake();
        $application = $this->payableApplication();
        $this->profile('bkash', $this->bkashCredentials());
        $checkout = 0;
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use (&$checkout) {
            if (str_ends_with($request->url(), '/token/grant')) {
                return Http::response(['id_token' => 'sandbox-token']);
            }
            if (str_ends_with($request->url(), '/checkout/create')) {
                $checkout++;

                return Http::response(['paymentID' => 'TEST-PAYMENT-'.$checkout, 'statusCode' => '0000',
                    'bkashURL' => 'https://sandbox.payment.bkash.com/?id='.$checkout]);
            }

            return Http::response(['paymentID' => $request['paymentID'], 'statusCode' => '0000',
                'transactionStatus' => $request['paymentID'] === 'TEST-PAYMENT-1' ? 'Cancelled' : 'Initiated']);
        });
        $route = route('account.ebt.payments.start', [$application->id, 'bkash']);
        $this->post($route)->assertRedirect('https://sandbox.payment.bkash.com/?id=1');
        $this->get(route('payments.return', ['provider' => 'bkash', 'paymentID' => 'TEST-PAYMENT-1', 'status' => 'success']))->assertRedirect();
        $this->assertDatabaseHas('payment_attempts', ['status' => 'cancelled', 'gateway_reference' => 'TEST-PAYMENT-1']);
        $this->post($route)->assertRedirect('https://sandbox.payment.bkash.com/?id=2');
        $this->assertDatabaseHas('payment_attempts', ['status' => 'pending', 'gateway_reference' => 'TEST-PAYMENT-2']);
        $this->assertDatabaseCount('payment_receipts', 0);
    }

    public function test_admin_refund_history_requires_reauthentication_and_respects_the_paid_balance(): void
    {
        $this->intake();
        $application = $this->payableApplication();
        $attempt = DB::table('payment_attempts')->insertGetId([
            'application_id' => $application->id, 'checkout_key' => (string) str()->uuid(), 'merchant_reference' => 'ST-PAY-TEST',
            'status' => 'paid', 'amount_minor' => 89550, 'provider' => 'bkash', 'environment' => 'sandbox',
        ]);
        $route = route('office.payments.refund', $attempt);
        $data = ['refund_reference' => 'REFUND-1', 'refund_amount' => '500.10', 'current_password' => 'password', 'confirm_refund' => '1'];
        $this->postJson($route, $data)->assertUnauthorized();
        $this->asMerchantAdmin();
        $this->postJson($route, array_replace($data, ['current_password' => 'wrong']))->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->post($route, $data)->assertRedirect(route('office.payments.index'));
        $this->post($route, $data)->assertRedirect(route('office.payments.index'));
        $this->postJson($route, array_replace($data, ['refund_reference' => 'REFUND-2', 'refund_amount' => '395.41']))
            ->assertUnprocessable()->assertJsonValidationErrors('refund_amount');
        $this->assertDatabaseCount('payment_refunds', 1);
        $this->assertDatabaseHas('payment_refunds', ['payment_attempt_id' => $attempt, 'provider_reference' => 'REFUND-1', 'amount_minor' => 50010, 'status' => 'recorded']);
        $this->assertSame('pending', $application->refresh()->status);
    }

    private function asMerchantAdmin(): void
    {
        $admin = User::factory()->create()->forceFill(['office_mfa_secret' => 'SAMPLE', 'office_mfa_last_step' => 1]);
        $admin->save();
        DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);
        $this->actingAs($admin->refresh(), 'office')->withSession(['office_auth_version' => $admin->auth_version, 'preferred_language' => 'en']);
    }

    private function payableApplication(): Application
    {
        $application = $this->openDraft();
        $application->forceFill(['status' => 'pending', 'submitted_at' => now(), 'tracking_number' => 'ST-PAYMENT-FIXTURE'])->save();

        return $application;
    }

    private function profile(string $provider, array $credentials): void
    {
        DB::table('merchant_payment_profiles')->insert([
            'provider' => $provider, 'environment' => 'sandbox', 'enabled' => true,
            'encrypted_credentials' => Crypt::encryptString(json_encode($credentials, JSON_THROW_ON_ERROR)),
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function bkashCredentials(): array
    {
        return ['app_key' => 'app-fixture', 'app_secret' => 'test-secret', 'username' => 'sandbox-user', 'password' => 'fixture-password'];
    }
}
