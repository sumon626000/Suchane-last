<?php

namespace Tests\Feature;

use App\Models\PortalAsset;
use App\Models\PortalEntry;
use App\Models\User;
use App\Support\PortalSection;
use Database\Seeders\HomeFeatureSeeder;
use Database\Seeders\HomepageLogoSeeder;
use Database\Seeders\PublicInformationFeatureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalPublishingTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_logo_can_be_replaced_and_linked_by_an_office_editor(): void
    {
        Storage::fake('portal_media');
        $this->seed(HomepageLogoSeeder::class);
        $this->assertDatabaseCount('portal_entries', 4);
        $entry = PortalEntry::query()->where('kind', PortalSection::HomepageLogo)->where('slug', 'suchana')->sole();
        $oldImage = $entry->assets()->sole();
        $this->get(route('home'))->assertOk()->assertSee('homepage-logos-heading')->assertSee(route('portal.media', $oldImage));

        $this->asVerifiedOffice($this->editor())->put(route('portal-admin.contents.update', $entry), [
            'kind' => PortalSection::HomepageLogo->value,
            'slug' => $entry->slug,
            'title_bn' => 'প্রতিষ্ঠানের লোগো',
            'title_en' => 'Institute logo',
            'position' => 1,
            'publication' => 'publish',
            'destination_url' => 'https://example.test/institute',
            'files' => [UploadedFile::fake()->image('logo.png')],
        ])->assertRedirectToRoute('portal-admin.contents.edit', $entry);

        $newImage = $entry->assets()->sole();
        Storage::disk('portal_media')->assertMissing($oldImage->storage_key);
        $this->actingAsGuest('office')->get(route('home'))->assertOk()->assertSeeInOrder([
            'homepage-logos-heading', 'href="https://example.test/institute"', route('portal.media', $newImage),
        ], false);
        $this->get(route('portal.media', $newImage))->assertOk();
    }

    public function test_home_feature_cards_can_be_edited_and_hidden_by_an_office_editor(): void
    {
        Storage::fake('portal_media');
        $this->seed(HomeFeatureSeeder::class);
        $this->seed(HomeFeatureSeeder::class);
        $this->assertDatabaseCount('portal_entries', 6);
        $this->get(route('home'))->assertOk()->assertSeeText('অভিযোগ প্রতিকার ব্যবস্থাপনা');

        $feature = PortalEntry::query()->where('slug', 'about-us')->sole();
        $editor = $this->editor();
        $payload = [
            'kind' => PortalSection::HomeFeature->value,
            'slug' => $feature->slug,
            'title_bn' => 'নতুন তথ্য',
            'title_en' => 'Updated Information',
            'position' => 0,
            'publication' => 'publish',
            'details' => ['links' => [['label_bn' => 'কোর্স দেখুন', 'label_en' => 'Browse Courses', 'url' => '/courses']]],
        ];
        $invalid = $payload;
        $invalid['details']['links'][0]['url'] = '//example.org';
        $this->asVerifiedOffice($editor)->putJson(route('portal-admin.contents.update', $feature), $invalid)
            ->assertUnprocessable()->assertJsonValidationErrors('details.links.0.url');
        $this->get(route('portal-admin.contents.edit', $feature))->assertOk()->assertSee('details[links][0][url]', false);
        $this->put(route('portal-admin.contents.update', $feature), $payload + ['files' => [UploadedFile::fake()->image('icon.png')]])
            ->assertRedirectToRoute('portal-admin.contents.edit', $feature);

        $iconUrl = route('portal.media', $feature->assets()->sole());
        $this->actingAsGuest('office')->get(route('home'))->assertOk()
            ->assertSeeText('নতুন তথ্য')->assertSee('href="/courses"', false)->assertSee($iconUrl);
        $this->get($iconUrl)->assertOk();

        $payload['publication'] = 'draft';
        $this->asVerifiedOffice($editor)->put(route('portal-admin.contents.update', $feature), $payload)->assertRedirect();
        $this->actingAsGuest('office')->get(route('home'))->assertOk()->assertDontSeeText('নতুন তথ্য');
        $this->get($iconUrl)->assertNotFound();
    }

    public function test_publication_requires_an_active_user_with_portal_permission(): void
    {
        $this->get(route('portal-admin.contents.index'))->assertRedirectToRoute('office.login');
        $this->actingAs(User::factory()->create())->postJson(route('portal-admin.contents.store'))->assertUnauthorized();
        $this->asVerifiedOffice($this->editor(active: false))->get(route('portal-admin.contents.create'))->assertRedirectToRoute('office.login');
        $this->assertDatabaseCount('portal_entries', 0);
    }

    public function test_editor_can_preview_and_schedule_a_bilingual_notice_then_archive_it(): void
    {
        $this->freezeTime();
        $editor = $this->editor();
        $this->asVerifiedOffice($editor)->get(route('portal-admin.contents.create'))->assertOk();
        $this->post(route('portal-admin.contents.store'), $this->notice())->assertRedirect();
        $entry = PortalEntry::sole();
        $this->assertNull($entry->published_at);
        $this->get(route('portal-admin.contents.edit', $entry))->assertOk();
        $this->get(route('portal-admin.contents.preview', $entry))->assertOk()->assertSeeText($entry->title_bn);

        $publicLink = route('portal.entry', [$entry->kind, $entry->slug]);
        $this->actingAsGuest()->get($publicLink)->assertNotFound();
        $this->get(route('portal.section', $entry->kind))->assertOk()->assertDontSeeText($entry->title_bn);

        $publication = now()->addDay()->setTimezone('Asia/Dhaka')->format('Y-m-d\TH:i');
        $this->asVerifiedOffice($editor)->put(route('portal-admin.contents.update', $entry), $this->notice([
            'publication' => 'publish', 'publish_at' => $publication,
        ]))->assertRedirectToRoute('portal-admin.contents.edit', $entry);
        $this->actingAsGuest()->get($publicLink)->assertNotFound();
        $this->get(route('portal.sitemap'))->assertOk()->assertDontSee($publicLink);

        $this->travel(2)->days();
        $this->get(route('home'))->assertOk()->assertSeeText($entry->title_bn);
        $this->withSession(['preferred_language' => 'en'])->get($publicLink)->assertOk()
            ->assertSeeText('Sample notice')->assertSee(e('<b>Test content</b>'), false)
            ->assertDontSee('<b>Test content</b>', false);
        $this->get(route('portal.sitemap'))->assertSee($publicLink);

        $this->asVerifiedOffice($editor)->delete(route('portal-admin.contents.archive', $entry))->assertRedirectToRoute('portal-admin.contents.index');
        $this->actingAsGuest()->get($publicLink)->assertNotFound();
        $this->assertNotNull($entry->refresh()->archived_at);
    }

    public function test_upload_is_private_until_publication_and_editor_can_update_bilingual_alternative_text(): void
    {
        Storage::fake('portal_media');
        $editor = $this->editor();
        $this->asVerifiedOffice($editor)->post(route('portal-admin.contents.store'), $this->notice([
            'kind' => PortalSection::Gallery->value,
            'files' => [UploadedFile::fake()->image('sample.png')],
        ]))->assertRedirect();
        $entry = PortalEntry::sole();
        $asset = $entry->assets()->sole();
        Storage::disk('portal_media')->assertExists($asset->storage_key);
        $url = route('portal.media', $asset);
        $this->get($url)->assertOk();
        $this->actingAsGuest()->get($url)->assertNotFound();

        $this->asVerifiedOffice($editor)->put(route('portal-admin.contents.assets.update', [$entry, $asset]), [
            'alt_bn' => 'প্রশিক্ষণের নমুনা ছবি', 'alt_en' => 'Sample training photo', 'position' => 0,
        ])->assertRedirectToRoute('portal-admin.contents.edit', $entry);
        $this->put(route('portal-admin.contents.update', $entry), $this->notice([
            'kind' => PortalSection::Gallery->value, 'publication' => 'publish',
        ]))->assertRedirect();

        $this->actingAsGuest()->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('portal.section', 'gallery'))->assertOk()->assertSee('data-alt-en="Sample training photo"', false)
            ->assertSee('<button class="asset-zoom" type="button" data-asset-zoom aria-haspopup="dialog">', false)
            ->assertDontSee('class="asset-zoom" href=', false);
    }

    public function test_editor_gets_validation_for_missing_translation_and_an_unsupported_file(): void
    {
        Storage::fake('portal_media');
        $this->asVerifiedOffice($this->editor())->postJson(route('portal-admin.contents.store'), $this->notice([
            'title_en' => '',
            'files' => [UploadedFile::fake()->create('sample.txt', 2, 'text/plain')],
        ]))->assertUnprocessable()->assertJsonValidationErrors(['title_en', 'files.0']);

        $this->assertDatabaseCount('portal_entries', 0);
        Storage::disk('portal_media')->assertDirectoryEmpty('items');
    }

    public function test_published_pdfs_download_and_archiving_removes_public_access(): void
    {
        Storage::fake('portal_media');
        $editor = $this->editor();
        $this->asVerifiedOffice($editor)->post(route('portal-admin.contents.store'), $this->notice([
            'kind' => PortalSection::Downloads->value,
            'slug' => 'sample-form', 'publication' => 'publish',
            'files' => [UploadedFile::fake()->create('sample.pdf', 3, 'application/pdf')],
        ]))->assertRedirect();
        $entry = PortalEntry::sole();
        $asset = $entry->assets()->sole();
        $url = route('portal.media', $asset);

        $this->actingAsGuest()->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload('sample-form-'.$asset->id.'.pdf');

        $this->asVerifiedOffice($editor)->delete(route('portal-admin.contents.archive', $entry))->assertRedirect();
        $this->actingAsGuest()->get($url)->assertNotFound();
    }

    public function test_an_editor_can_replace_a_logo_and_a_rejected_upload_preserves_the_current_logo(): void
    {
        Storage::fake('portal_media');
        $this->asVerifiedOffice($this->editor());
        $data = $this->notice([
            'kind' => PortalSection::Branding->value, 'slug' => 'suchana-logo', 'publication' => 'publish',
        ]);
        $this->post(route('portal-admin.contents.store'), $data + [
            'files' => [UploadedFile::fake()->image('first.png')],
        ])->assertRedirect();
        $entry = PortalEntry::sole();
        $first = $entry->assets()->sole();

        $this->putJson(route('portal-admin.contents.update', $entry), $data + [
            'files' => [UploadedFile::fake()->create('rejected.txt', 1, 'text/plain')],
        ])->assertUnprocessable()->assertJsonValidationErrors('files.0');
        Storage::disk('portal_media')->assertExists($first->storage_key);
        $this->get(route('home'))->assertSee(route('portal.media', $first));

        $this->put(route('portal-admin.contents.update', $entry), $data + [
            'files' => [UploadedFile::fake()->image('replacement.png')],
        ])->assertRedirectToRoute('portal-admin.contents.edit', $entry);
        $replacement = $entry->assets()->sole();
        Storage::disk('portal_media')->assertMissing($first->storage_key);
        $this->actingAsGuest()->get(route('home'))->assertOk()->assertSee(route('portal.media', $replacement));
    }

    public function test_management_information_appears_on_the_home_page(): void
    {
        $this->asVerifiedOffice($this->editor())->post(route('portal-admin.contents.store'), $this->notice([
            'kind' => PortalSection::Management->value, 'publication' => 'publish',
            'title_en' => 'Sample management member',
            'details' => ['role_bn' => 'নমুনা পদ', 'role_en' => 'Sample designation', 'organization_bn' => 'নমুনা সংস্থা', 'organization_en' => 'Sample organization'],
        ]))->assertRedirect();

        $this->actingAsGuest()->withSession(['preferred_language' => 'en'])->get(route('home'))->assertOk()
            ->assertSeeText('Sample management member')->assertSeeText('Sample designation')->assertSeeText('Sample organization');
    }

    public function test_research_requires_a_date_and_a_pdf_or_link_to_publish(): void
    {
        $this->asVerifiedOffice($this->editor());
        $data = $this->notice([
            'kind' => PortalSection::Research->value, 'publication' => 'publish', 'title_en' => 'Sample research',
        ]);
        $this->postJson(route('portal-admin.contents.store'), $data)->assertUnprocessable()
            ->assertJsonValidationErrors('details.research_date');
        $data['details']['research_date'] = '2026-09-10';
        $this->postJson(route('portal-admin.contents.store'), $data)->assertUnprocessable()
            ->assertJsonValidationErrors('files');
        $data['destination_url'] = 'https://example.com/research';
        $this->post(route('portal-admin.contents.store'), $data)->assertRedirect();

        $this->actingAsGuest()->withSession(['preferred_language' => 'en'])->get(route('portal.entry', ['research', $data['slug']]))
            ->assertOk()->assertSeeText('Sample research')->assertSee('datetime="2026-09-10"', false)->assertSee('https://example.com/research');
    }

    public function test_citizen_charter_requires_bilingual_service_information_on_publication(): void
    {
        $this->asVerifiedOffice($this->editor());
        $data = $this->notice(['kind' => PortalSection::Charter->value, 'publication' => 'publish']);
        $this->postJson(route('portal-admin.contents.store'), $data)->assertUnprocessable()
            ->assertJsonValidationErrors(['details.service_fees_bn', 'details.service_timing_en', 'details.service_contact_en', 'details.service_documents_bn']);
        foreach (PortalSection::Charter->bilingualDetails() as $key) {
            $data['details'][$key.'_bn'] = 'বাংলা বিবরণ';
            $data['details'][$key.'_en'] = 'English '.str_replace('_', ' ', $key);
        }
        $this->post(route('portal-admin.contents.store'), $data)->assertRedirect();

        $this->actingAsGuest()->withSession(['preferred_language' => 'en'])->get(route('portal.entry', ['citizens-charter', $data['slug']]))
            ->assertOk()->assertSeeText('English service contact')->assertSeeText('English service fees');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function notice(array $overrides = []): array
    {
        return $overrides + [
            'kind' => PortalSection::Notices->value, 'slug' => 'sample-notice',
            'title_bn' => 'নমুনা নোটিশ', 'title_en' => 'Sample notice',
            'body_bn' => 'নমুনা বিবরণ', 'body_en' => '<b>Test content</b>',
            'position' => 0, 'publication' => 'draft',
        ];
    }

    public function test_editor_can_save_portal_color_and_theme_and_legacy_requests_preserve_the_color(): void
    {
        $this->asVerifiedOffice($this->editor());
        $url = route('portal-admin.settings.update');
        $this->get(route('office.settings'))->assertOk()
            ->assertSee(route('portal-admin.settings.edit'));
        $this->get(route('portal-admin.settings.edit'))->assertOk()->assertSee('name="accent_color"', false);
        foreach (['green', 'blue', 'purple', 'teal'] as $color) {
            $this->put($url, ['support_email' => 'support@example.test', 'default_theme' => 'dark', 'accent_color' => $color])->assertRedirect();
            $this->get(route('home'))->assertOk()->assertSee('data-theme="dark"', false)
                ->assertSee('data-accent="'.$color.'"', false)->assertSee('css/portal-themes.css');
            $this->get(route('portal-admin.settings.edit'))->assertOk()->assertSee('data-theme="dark"', false)
                ->assertSee('data-accent="'.$color.'"', false)->assertSee('css/portal-themes.css');
        }
        $this->put($url, ['support_email' => 'support@example.test', 'default_theme' => 'light'])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('data-theme="light"', false)->assertSee('data-accent="teal"', false);
        $this->putJson($url, ['support_email' => 'support@example.test', 'default_theme' => 'light', 'accent_color' => '#ffffff; color:red'])
            ->assertUnprocessable()->assertJsonValidationErrors('accent_color');
        $this->assertSame('teal', json_decode(DB::table('portal_settings')->where('key', 'accent_color')->value('value'), true));
        $this->actingAsGuest('office')->put($url, ['accent_color' => 'blue'])->assertRedirect(route('office.login'));
    }

    public function test_admin_can_customize_emergency_contacts_and_remove_all_without_restoring_defaults(): void
    {
        $this->asVerifiedOffice($this->editor());
        $url = route('portal-admin.settings.update');
        $settings = ['support_email' => 'support@example.test', 'default_theme' => 'light'];
        $this->get(route('portal-admin.settings.edit'))->assertOk()->assertSee('data-emergency-add', false);
        $this->put($url, $settings + ['emergency_contacts_present' => 1, 'emergency_contacts' => [
            4 => ['০১৭১২৩৪৫৬৭৮', 'প্রশিক্ষণ সহায়তা', 'Training help'],
        ]])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('tel:01712345678', false)
            ->assertSee('Training help')->assertDontSee('tel:999', false);
        $this->put($url, $settings)->assertRedirect();
        $this->get(route('home'))->assertSee('tel:01712345678', false);
        $this->put($url, $settings + ['emergency_contacts_present' => 1])->assertRedirect();
        $this->get(route('home'))->assertDontSee('tel:01712345678', false)->assertDontSee('id="emergency-heading"', false);
    }

    public function test_emergency_contact_updates_reject_invalid_numbers_and_require_office_access(): void
    {
        $this->asVerifiedOffice($this->editor());
        $url = route('portal-admin.settings.update');
        $settings = ['support_email' => 'support@example.test', 'default_theme' => 'light'];
        foreach (['javascript:alert(1)', '12', '999;123', '999#'] as $number) {
            $this->putJson($url, $settings + ['emergency_contacts' => [[$number, 'সহায়তা', 'Help']]])
                ->assertUnprocessable()->assertJsonValidationErrors('emergency_contacts.0.0');
        }
        $this->putJson($url, $settings + ['emergency_contacts' => [['999', '', 'Help']]])
            ->assertUnprocessable()->assertJsonValidationErrors('emergency_contacts.0.1');
        $this->assertDatabaseMissing('portal_settings', ['key' => 'emergency_contacts']);
        $this->actingAsGuest('office')->put($url, $settings + ['emergency_contacts' => []])->assertRedirect(route('office.login'));
    }

    public function test_information_cards_are_visible_with_existing_cards_and_link_to_editable_public_sections(): void
    {
        $this->asVerifiedOffice($this->editor());
        $this->seed(HomeFeatureSeeder::class);
        $this->seed(PublicInformationFeatureSeeder::class);
        $this->get(route('home'))->assertOk()->assertSeeText('তথ্য অধিকার')->assertSeeText('আইন ও নীতিমালা');
        foreach (['information-officers', 'information-forms', 'information-rights', 'laws', 'regulations'] as $section) {
            $this->get(route('portal.section', $section))->assertOk();
        }
        $this->post(route('portal-admin.contents.store'), $this->notice([
            'kind' => 'information-officers', 'slug' => 'designated-officer',
            'title_bn' => 'দায়িত্বপ্রাপ্ত কর্মকর্তা', 'title_en' => 'Designated officer', 'publication' => 'publish',
        ]))->assertRedirect();
        $this->get(route('portal.section', 'information-officers'))->assertOk()->assertSeeText('দায়িত্বপ্রাপ্ত কর্মকর্তা');
        $this->get(route('portal.entry', ['section' => 'information-officers', 'slug' => 'designated-officer']))->assertOk();
        $card = PortalEntry::where('kind', 'home-features')->where('slug', 'right-to-information')->sole();
        $card->update(['title_bn' => 'সম্পাদিত তথ্য অধিকার']);
        $this->seed(PublicInformationFeatureSeeder::class);
        $this->assertSame('সম্পাদিত তথ্য অধিকার', $card->fresh()->title_bn);
        $this->assertSame(8, PortalEntry::where('kind', 'home-features')->count());
    }

    public function test_home_gallery_uses_published_images_and_admin_controls_social_video_and_visibility(): void
    {
        $this->asVerifiedOffice($this->editor());
        $gallery = PortalEntry::factory()->published()->create(['kind' => PortalSection::Gallery]);
        $first = PortalAsset::factory()->for($gallery, 'entry')->create(['media_type' => 'image/jpeg']);
        PortalAsset::factory()->for($gallery, 'entry')->create(['media_type' => 'image/png']);
        $draft = PortalEntry::factory()->create(['kind' => PortalSection::Gallery, 'published_at' => null]);
        $hidden = PortalAsset::factory()->for($draft, 'entry')->create(['media_type' => 'image/jpeg']);
        $url = route('portal-admin.settings.update');
        $settings = ['support_email' => 'help@example.test', 'default_theme' => 'light'];
        $this->put($url, $settings + [
            'home_gallery_enabled' => '1', 'home_gallery_autoplay' => '0', 'home_gallery_interval' => '7',
            'home_social_enabled' => '1', 'home_video_enabled' => '1',
            'home_video_url' => 'https://www.youtube.com/watch?v=example',
            'home_video_label_bn' => 'প্রশিক্ষণের ভিডিও দেখুন', 'home_video_label_en' => 'Watch training video',
            'youtube_url' => 'https://www.youtube.com/@suchana',
        ])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertSee('data-home-gallery', false)->assertSee('data-interval="7000"', false)
            ->assertSee('data-autoplay="0"', false)->assertSee(route('portal.media', $first))
            ->assertDontSee(route('portal.media', $hidden))->assertSee('data-gallery-thumb="1"', false)
            ->assertSee('class="home-social-icons"', false)->assertSee('https://www.youtube.com/@suchana')
            ->assertSee('https://www.youtube.com/watch?v=example')->assertSeeText('প্রশিক্ষণের ভিডিও দেখুন');
        $this->get(route('portal-admin.settings.edit'))->assertOk()->assertSee('name="home_gallery_interval"', false);
        $this->put($url, $settings + ['home_gallery_enabled' => '0', 'home_social_enabled' => '0', 'home_video_enabled' => '0'])->assertRedirect();
        $this->get(route('home'))->assertOk()->assertDontSee('data-home-gallery', false)
            ->assertDontSee('class="home-social-icons"', false)->assertDontSee('class="home-video-link"', false);
    }

    public function test_home_media_settings_reject_unsafe_links_and_out_of_range_intervals(): void
    {
        $this->asVerifiedOffice($this->editor());
        $this->putJson(route('portal-admin.settings.update'), [
            'support_email' => 'help@example.test', 'default_theme' => 'light',
            'home_video_url' => 'javascript:alert(1)', 'linkedin_url' => 'data:text/html,unsafe', 'home_gallery_interval' => 1,
        ])->assertUnprocessable()->assertJsonValidationErrors(['home_video_url', 'linkedin_url', 'home_gallery_interval']);
        $this->assertDatabaseMissing('portal_settings', ['key' => 'home_video_url']);
    }

    private function editor(bool $active = true): User
    {
        $this->seed();
        $user = User::factory()->create(['is_active' => $active]);
        DB::table('role_user')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
        ]);

        return $user;
    }
}
