<?php

namespace Tests\Feature;

use App\Models\PortalAsset;
use App\Models\PortalEntry;
use App\Models\PortalMenuItem;
use App\Models\User;
use App\Support\PortalSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_sections_and_new_catalogue_render_in_both_languages(): void
    {
        $this->seed();
        $this->get(route('home'))->assertOk()->assertSee('/partners')->assertSee('/certificate-information')
            ->assertSee('href="/branches"', false)->assertSeeText('আমাদের শাখাসমূহ')
            ->assertSee('href="/services"', false)->assertSee('href="/gallery"', false)
            ->assertSee('href="/certificate-showcase"', false)->assertDontSee('class="service-card"', false);
        $this->get(route('portal.section', 'services'))->assertOk()->assertSee('class="service-card"', false);
        foreach (['bn', 'en'] as $locale) {
            $this->withSession(['preferred_language' => $locale]);
            foreach (PortalSection::publicPaths() as $path) {
                $this->get(route('portal.section', $path))->assertOk()->assertSeeText(__('portal.'.$path, [], $locale));
            }
            $this->get(route('courses.index'))->assertOk()->assertSeeText(__('portal.no_courses', [], $locale));
            $this->get(route('branches.index'))->assertOk()->assertSeeText(__('portal.no_branches', [], $locale));
        }
        $this->get('/branding')->assertNotFound();
    }

    public function test_menu_updates_control_visibility_and_reject_invalid_parent_and_destination(): void
    {
        $this->asVerifiedOffice($this->editor())->get(route('portal-admin.menu.index'))->assertOk();
        $parent = PortalMenuItem::query()->where('code', 'resources')->firstOrFail();
        $item = PortalMenuItem::factory()->make([
            'label_bn' => 'নমুনা মেনু', 'label_en' => 'Sample menu item', 'parent_id' => $parent->id, 'position' => 15,
        ]);
        $this->post(route('portal-admin.menu.store'), $item->getAttributes())->assertRedirectToRoute('portal-admin.menu.index');
        $saved = PortalMenuItem::query()->where('code', $item->code)->firstOrFail();
        $this->get(route('home'))->assertSeeText($item->label_bn);

        $this->putJson(route('portal-admin.menu.update', $parent), [
            'parent_id' => $parent->id, 'destination' => 'file:///example.txt', ...$parent->only(['code', 'label_bn', 'label_en', 'position', 'is_visible']),
        ])->assertUnprocessable()->assertJsonValidationErrors(['parent_id', 'destination']);

        $saved->is_visible = false;
        $this->put(route('portal-admin.menu.update', $saved), $saved->getAttributes())->assertRedirect();
        $this->get(route('home'))->assertDontSeeText($item->label_bn);
    }

    public function test_admin_settings_drive_the_public_contact_email_and_default_theme(): void
    {
        $this->get(route('home'))->assertOk()
            ->assertSee('quick-contact__button--whatsapp', false)
            ->assertSee('quick-contact__button--facebook', false)
            ->assertSee('quick-contact__button--support', false)
            ->assertSee('contact?channel=whatsapp#support-form', false)
            ->assertSee('contact?channel=facebook#support-form', false);
        $this->asVerifiedOffice($this->editor())->get(route('portal-admin.settings.edit'))->assertOk();
        $this->put(route('portal-admin.settings.update'), [
            'support_email' => 'sample@example.com', 'default_theme' => 'dark',
            'whatsapp_url' => 'https://example.com/whatsapp', 'facebook_url' => 'https://example.com/facebook',
            'hero_title_bn' => 'নমুনা প্রশিক্ষণ কেন্দ্র', 'hero_title_en' => 'Sample Training Centre',
        ])->assertRedirectToRoute('portal-admin.settings.edit');

        $this->actingAsGuest()->get(route('home'))->assertOk()->assertSeeInOrder([
            '<span lang="bn">নমুনা প্রশিক্ষণ কেন্দ্র</span>',
            '<span lang="en">Sample Training Centre</span>',
        ], false);

        $this->actingAsGuest()->get(route('portal.section', 'contact'))->assertOk()
            ->assertSee('mailto:sample@example.com')->assertSee('data-theme="dark"', false)
            ->assertSee('href="https://example.com/whatsapp"', false)->assertSee('href="https://example.com/facebook"', false)
            ->assertSee('id="support-form"', false)->assertDontSee('contact?channel=whatsapp#support-form', false);
    }

    public function test_course_and_branch_pages_only_show_active_catalogue_records(): void
    {
        DB::table('courses')->insert([
            ['code' => 'sample-active', 'title_bn' => 'নমুনা কোর্স', 'title_en' => 'Sample active course', 'is_active' => true],
            ['code' => 'sample-inactive', 'title_bn' => 'অপ্রকাশিত কোর্স', 'title_en' => 'Sample unpublished course', 'is_active' => false],
        ]);
        DB::table('branches')->insert([
            ['code' => 'sample-active', 'name_bn' => 'নমুনা শাখা', 'name_en' => 'Sample active branch', 'is_active' => true],
            ['code' => 'sample-inactive', 'name_bn' => 'অপ্রকাশিত শাখা', 'name_en' => 'Sample unpublished branch', 'is_active' => false],
        ]);
        $coursePhoto = PortalEntry::factory()->published()->create(['kind' => PortalSection::CoursePhoto, 'slug' => 'sample-active']);
        $branchPhoto = PortalEntry::factory()->published()->create(['kind' => PortalSection::BranchPhoto, 'slug' => 'sample-active']);
        $courseAsset = PortalAsset::factory()->for($coursePhoto, 'entry')->create();
        $branchAsset = PortalAsset::factory()->for($branchPhoto, 'entry')->create();

        $this->withSession(['preferred_language' => 'en'])->get(route('courses.index'))->assertOk()
            ->assertSeeText('Sample active course')->assertDontSeeText('Sample unpublished course');
        $this->get(route('courses.show', 'sample-active'))->assertOk()->assertSeeText('Sample active course')->assertSee(route('portal.media', $courseAsset));
        $this->get(route('courses.show', 'sample-inactive'))->assertNotFound();
        $this->get(route('branches.index'))->assertOk()
            ->assertSeeText('Sample active branch')->assertDontSeeText('Sample unpublished branch')->assertSee(route('portal.media', $branchAsset));
        $this->get(route('home'))->assertOk()
            ->assertSee('class="panel-heading homepage-branches-link" href="'.route('branches.index').'"', false)
            ->assertDontSeeText('Sample active branch');
    }

    public function test_open_batches_and_course_offerings_follow_publication_dates_and_branch_activity(): void
    {
        $branchId = DB::table('branches')->insertGetId([
            'code' => 'sample-branch', 'name_bn' => 'নমুনা শাখা', 'name_en' => 'Sample branch', 'is_active' => true,
        ]);
        $courseId = DB::table('courses')->insertGetId([
            'code' => 'sample-course', 'title_bn' => 'নমুনা কোর্স', 'title_en' => 'Sample course', 'is_active' => true,
        ]);
        $sessionId = DB::table('admission_sessions')->insertGetId([
            'code' => 'sample-session', 'title_bn' => 'নমুনা সেশন', 'title_en' => 'Sample session',
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDays(3), 'published_at' => now()->subDay(),
        ]);
        $offeringId = DB::table('admission_offerings')->insertGetId([
            'admission_session_id' => $sessionId, 'branch_id' => $branchId, 'course_id' => $courseId,
            'capacity' => 20, 'fee_minor' => 125000, 'is_active' => true,
        ]);
        DB::table('batches')->insert([
            'admission_offering_id' => $offeringId, 'code' => 'sample-batch', 'title_bn' => 'নমুনা ব্যাচ',
            'title_en' => 'Sample active batch', 'is_active' => true, 'capacity' => 20,
        ]);

        $this->withSession(['preferred_language' => 'en'])->get(route('home'))->assertOk()
            ->assertSee(route('courses.index'))->assertDontSeeText('Sample branch')->assertSeeText('Sample active batch');
        $this->get(route('courses.index'))->assertOk()->assertSeeText('Sample course')
            ->assertSee(route('courses.show', 'sample-course'));
        $this->get(route('courses.show', 'sample-course'))->assertOk()->assertSeeText('BDT 1,250.00');

        DB::table('branches')->where('id', $branchId)->update(['is_active' => false]);
        $this->get(route('home'))->assertDontSeeText('Sample active batch');
        $this->get(route('courses.show', 'sample-course'))->assertDontSeeText('BDT 1,250.00');
    }

    private function editor(): User
    {
        $this->seed();
        $user = User::factory()->create(['is_active' => true]);
        DB::table('role_user')->insert([
            'user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id'),
        ]);

        return $user;
    }
}
