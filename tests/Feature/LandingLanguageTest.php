<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_uses_bangla_by_default(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="bn"', false)
            ->assertSeeText('প্রতিষ্ঠান পরিচিতি')
            ->assertSee('mailto:help@suchana.bd');
    }

    public function test_visitors_can_switch_to_english_and_back(): void
    {
        $this->post(route('language.update', 'en'))
            ->assertRedirectToRoute('home')
            ->assertSessionHas('preferred_language', 'en');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<html lang="en"', false)
            ->assertSeeText('About the institute');

        $this->post(route('language.update', 'bn'))
            ->assertRedirectToRoute('home')
            ->assertSessionHas('preferred_language', 'bn');

        $this->get(route('home'))->assertSee('<html lang="bn"', false);
    }

    public function test_unsupported_languages_do_not_replace_the_preference(): void
    {
        $this->withSession(['preferred_language' => 'en'])
            ->post('/language/fr')
            ->assertNotFound()
            ->assertSessionHas('preferred_language', 'en');
    }
}
