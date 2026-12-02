<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LocalizedValues;
use App\Support\SiteLanguage;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Notification as Message;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class LocalizationFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_inline_language_switch_saves_session_and_language_cookie(): void
    {
        $this->postJson(route('language.update', 'en'))
            ->assertOk()
            ->assertExactJson(['locale' => 'en'])
            ->assertCookie(SiteLanguage::CookieName, 'en', false)
            ->assertSessionHas(SiteLanguage::SessionKey, 'en');

        $this->get(route('home'))
            ->assertHeader('Content-Language', 'en')
            ->assertSeeText('About the institute');
    }

    public function test_an_authenticated_language_preference_is_restored_from_the_new_database(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('language.update', 'en'))->assertOk();

        $this->assertDatabaseHas('users', ['id' => $user->id, 'preferred_locale' => 'en']);
        $this->withSession([SiteLanguage::SessionKey => null])->get(route('home'))
            ->assertHeader('Content-Language', 'en')
            ->assertSee('<html lang="en"', false);
    }

    public function test_session_preference_takes_priority_over_an_accounts_saved_default(): void
    {
        $user = User::factory()->create(['preferred_locale' => 'en']);

        $this->actingAs($user)
            ->withSession([SiteLanguage::SessionKey => 'bn'])
            ->get(route('home'))
            ->assertHeader('Content-Language', 'bn')
            ->assertSeeText('প্রতিষ্ঠান পরিচিতি');
    }

    public function test_notification_locale_uses_the_recipient_preference(): void
    {
        Notification::fake();
        $recipient = User::factory()->create(['preferred_locale' => 'en']);
        $notification = new class extends Message
        {
            /** @return list<string> */
            public function via(object $notifiable): array
            {
                return ['mail'];
            }
        };

        Notification::send($recipient, $notification);

        Notification::assertSentTo($recipient, $notification::class, fn (Message $message, array $channels, User $user, ?string $locale): bool => $locale === 'en');
    }

    public function test_not_found_page_uses_the_selected_language_and_preserves_404_status(): void
    {
        $this->get('/missing-phase-three-page')
            ->assertNotFound()
            ->assertHeader('Content-Language', 'bn')
            ->assertSeeText('পাতাটি পাওয়া যায়নি');

        $this->withUnencryptedCookie(SiteLanguage::CookieName, 'en')->get('/missing-phase-three-page')
            ->assertNotFound()
            ->assertHeader('Content-Language', 'en')
            ->assertSeeText('Page not found');
    }

    public function test_error_renderer_preserves_retry_header_and_api_json(): void
    {
        Route::get('/phase-three-rate-check', function (): never {
            abort(429, '', ['Retry-After' => '12']);
        });

        $this->withUnencryptedCookie(SiteLanguage::CookieName, 'en')->get('/phase-three-rate-check')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After', '12')
            ->assertSeeText('Too many requests');

        $this->getJson('/api/missing-phase-three-page')
            ->assertNotFound()
            ->assertJsonStructure(['message'])
            ->assertDontSee('<html', false);

        $this->postJson('/api/login', [], ['Accept-Language' => 'en-US,en;q=0.9'])
            ->assertUnprocessable()->assertHeader('Content-Language', 'en')
            ->assertJsonPath('errors.login.0', __('validation.required', ['attribute' => 'login'], 'en'));
        $this->postJson('/api/login', [], ['Accept-Language' => 'bn'])
            ->assertUnprocessable()->assertHeader('Content-Language', 'bn')
            ->assertJsonPath('errors.login.0', __('validation.required', ['attribute' => __('validation.attributes.login', [], 'bn')], 'bn'));
    }

    public function test_production_style_server_error_hides_internal_exception_details(): void
    {
        config(['app.debug' => false]);
        Route::get('/phase-three-server-check', function (): never {
            throw new \RuntimeException('Synthetic internal failure details');
        });

        $this->withUnencryptedCookie(SiteLanguage::CookieName, 'en')->get('/phase-three-server-check')
            ->assertInternalServerError()
            ->assertSeeText('Something went wrong')
            ->assertDontSee('Synthetic internal failure details');
    }

    public function test_validation_messages_select_the_language_and_replace_attribute_labels(): void
    {
        app()->setLocale('bn');
        $this->assertSame('মোবাইল নম্বর পূরণ করুন।', Validator::make([], ['mobile' => ['required']])->errors()->first());
        app()->setLocale('en');
        $this->assertSame('The mobile field is required.', Validator::make([], ['mobile' => ['required']])->errors()->first());
    }

    public function test_current_catalogs_have_matching_key_coverage(): void
    {
        foreach (['landing', 'language', 'errors', 'portal', 'accounts', 'catalogue', 'ebt', 'workflow', 'payments', 'academic', 'certificates', 'communications', 'api_contract', 'operations', 'pwa'] as $group) {
            $bangla = Lang::get($group, [], 'bn', fallback: false);
            $english = Lang::get($group, [], 'en', fallback: false);
            $this->assertEqualsCanonicalizing(array_keys(Arr::dot($english)), array_keys(Arr::dot($bangla)), $group);
        }

        foreach (['auth', 'passwords', 'pagination', 'validation'] as $group) {
            $english = Lang::get($group, [], 'en', fallback: false);
            unset($english['custom'], $english['attributes']);
            $missing = array_filter(array_keys(Arr::dot($english)), fn (string $line): bool => ! Lang::hasForLocale($group.'.'.$line, 'bn'));

            $this->assertSame([], $missing, $group.' contains missing Bengali lines');
        }
    }

    public function test_localized_values_preserve_money_precision_and_use_dhaka_dates(): void
    {
        $this->assertSame('৳১,২৫০.০৫', LocalizedValues::taka(125005, SiteLanguage::Bangla));
        $this->assertSame('BDT 1,250.05', LocalizedValues::taka(125005, SiteLanguage::English));
        $this->assertSame('01701234567', LocalizedValues::normalizeDigits('০১৭০১২৩৪৫৬৭'));

        $utc = CarbonImmutable::parse('2026-11-30 19:00:00', 'UTC');
        $this->assertSame('December 1, 2026', LocalizedValues::date($utc, SiteLanguage::English));
        $this->assertStringContainsString('ডিসেম্বর', LocalizedValues::date($utc, SiteLanguage::Bangla));
    }
}
