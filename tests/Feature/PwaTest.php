<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_has_one_install_identity_and_localized_shortcuts(): void
    {
        $default = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')
            ->assertHeaderMissing('Set-Cookie')->assertJsonPath('lang', 'bn')->assertJsonPath('short_name', 'সূচনা');
        $english = $this->get('/manifest.webmanifest?lang=en')->assertOk()
            ->assertJsonPath('lang', 'en')->assertJsonPath('short_name', 'Suchana')->assertJsonPath('display', 'standalone')
            ->assertJsonPath('id', '/')->assertJsonPath('scope', '/')->assertJsonPath('start_url', '/')
            ->assertJsonPath('shortcuts.0.url', '/courses')->assertJsonPath('shortcuts.1.url', '/account/admission-selection')
            ->assertJsonPath('shortcuts.2.url', '/track')->assertJsonPath('shortcuts.2.name', 'Track application');
        $this->assertSame($default->json('id'), $english->json('id'));
        foreach ($english->json('icons') as $icon) {
            [$width, $height] = getimagesize(public_path(ltrim($icon['src'], '/')));
            $this->assertSame("$width".'x'."$height", $icon['sizes']);
        }
        $this->get('/manifest.webmanifest?lang[0]=en')->assertOk()->assertJsonPath('lang', 'bn');
    }

    public function test_public_install_page_offers_setup_steps_without_an_unreleased_apk(): void
    {
        $this->get('/')->assertOk()->assertSee(route('pwa.install'));
        $this->get('/install-app')->assertOk()
            ->assertSee('data-pwa-install', false)
            ->assertSeeText('Android · Chrome')->assertSeeText('iPhone / iPad · Safari')
            ->assertDontSee(route('pwa.android'));
        $this->get('/downloads/suchana-android.apk')->assertNotFound();
    }

    public function test_offline_shell_contains_only_localized_recovery_and_has_no_session_cookie(): void
    {
        $this->get('/offline')->assertOk()->assertHeaderMissing('Set-Cookie')->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSeeText('ইন্টারনেট সংযোগ নেই')->assertSeeText('You are offline')->assertDontSee('name="_token"', false);
        $this->get('/sw.js')->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=UTF-8')
            ->assertHeader('Service-Worker-Allowed', '/')->assertHeaderMissing('Set-Cookie')
            ->assertSee('const release = "', false)->assertSee('no-store');
        $this->get('/')->assertOk()->assertSee('rel="manifest" href="/manifest.webmanifest?lang=bn"', false);
        $this->get('/student')->assertRedirect(route('login'));
    }
}
