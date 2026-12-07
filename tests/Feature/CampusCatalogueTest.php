<?php

namespace Tests\Feature;

use App\Models\PortalAsset;
use App\Models\PortalEntry;
use App\Models\User;
use App\Support\PortalSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CampusCatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_office_can_create_geography_and_only_activate_a_branch_with_a_matching_pair(): void
    {
        $this->seed();
        Storage::fake('portal_media');
        $this->asVerifiedOffice($this->staff('admin'));
        $this->get(route('catalogue.directory.create', 'branches'))->assertOk();
        $this->post(route('catalogue.directory.store', 'districts'), $this->place('test-district'))->assertRedirect();
        $district = DB::table('districts')->sole()->id;
        $this->post(route('catalogue.directory.store', 'upazilas'), $this->place('test-upazila') + ['district_id' => $district])->assertRedirect();
        $upazila = DB::table('upazilas')->sole()->id;
        $otherDistrict = DB::table('districts')->insertGetId($this->place('other-district'));
        $branch = $this->place('test-branch') + ['is_active' => true, 'upazila_id' => $upazila];

        $this->postJson(route('catalogue.directory.store', 'branches'), $branch + ['district_id' => $otherDistrict])
            ->assertUnprocessable()->assertJsonValidationErrors('upazila_id');
        $this->post(route('catalogue.directory.store', 'branches'), $branch + [
            'district_id' => $district, 'photo' => UploadedFile::fake()->image('branch.png', 220, 160),
            'address_bn' => 'নমুনা ঠিকানা', 'address_en' => 'Sample address', 'map_url' => 'https://example.test/office',
        ])->assertRedirect();
        $branchId = DB::table('branches')->sole()->id;
        $asset = PortalAsset::sole();
        $this->get(route('catalogue.directory.edit', ['branches', $branchId]))->assertOk()->assertSee(route('portal.media', $asset))
            ->assertSee('data-campus-map-preview')->assertSee('data-campus-photo-preview');
        $this->get(route('branches.index'))->assertOk()->assertSee(route('portal.media', $asset))->assertSee('https://example.test/office');
        $this->get(route('home'))->assertOk()->assertDontSee(route('portal.media', $asset))->assertDontSee('https://example.test/office');

        $this->deleteJson(route('catalogue.directory.remove', ['districts', $district]))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->deleteJson(route('catalogue.directory.remove', ['upazilas', $upazila]))->assertUnprocessable()->assertJsonValidationErrors('code');
        $this->delete(route('catalogue.directory.remove', ['districts', $otherDistrict]))->assertRedirectToRoute('catalogue.directory.index', 'districts');
        $this->assertDatabaseHas('branches', ['id' => $branchId, 'upazila_id' => $upazila]);
        $this->put(route('catalogue.directory.update', ['branches', $branchId]), array_replace($branch, ['district_id' => $district, 'is_active' => false]))
            ->assertRedirect();
        $this->actingAsGuest('office')->get(route('portal.media', $asset))->assertNotFound();
    }

    public function test_course_photo_uses_the_edited_code_and_can_be_removed_from_the_catalogue(): void
    {
        $this->seed();
        Storage::fake('portal_media');
        $admin = $this->staff('admin');
        $this->asVerifiedOffice($admin);
        $data = [
            'code' => 'test-training', 'title_bn' => 'নমুনা কোর্স', 'title_en' => 'Training example',
            'duration_bn' => 'তিন মাস', 'duration_en' => 'Three months', 'eligibility_bn' => 'পরীক্ষার তথ্য',
            'eligibility_en' => 'Example eligibility', 'level' => 'Level 2', 'position' => 0, 'is_active' => true,
        ];
        $this->post(route('catalogue.directory.store', 'courses'), $data + [
            'photo' => UploadedFile::fake()->image('course.png'),
        ])->assertRedirect();
        $course = DB::table('courses')->sole();
        $asset = PortalAsset::sole();
        $this->postJson(route('catalogue.directory.store', 'courses'), $data)->assertUnprocessable()->assertJsonValidationErrors('code');
        $data['code'] = 'edited-training';
        $this->put(route('catalogue.directory.update', ['courses', $course->id]), $data)->assertRedirect();
        $this->get(route('courses.show', 'edited-training'))->assertOk()->assertSee(route('portal.media', $asset))->assertSeeText('Level 2');
        $this->get(route('courses.show', 'test-training'))->assertNotFound();

        $this->put(route('catalogue.directory.update', ['courses', $course->id]), $data + ['remove_photo' => true])->assertRedirect();
        Storage::disk('portal_media')->assertMissing($asset->storage_key);
        $this->get(route('courses.show', 'edited-training'))->assertOk()->assertDontSee(route('portal.media', $asset));
    }

    public function test_branch_manager_catalogue_and_reports_are_limited_to_assigned_branches(): void
    {
        $this->seed();
        $one = DB::table('branches')->insertGetId($this->place('own-branch') + ['is_active' => true]);
        $two = DB::table('branches')->insertGetId($this->place('other-branch') + ['is_active' => true]);
        $manager = $this->staff('branch-manager', $one);
        $inside = $this->staff('student');
        $inside->forceFill(['name' => '@Local Student', 'primary_branch_id' => $one])->save();
        $outside = $this->staff('student');
        $outside->forceFill(['name' => 'Other Student', 'primary_branch_id' => $two])->save();
        $this->asVerifiedOffice($manager);

        $this->get(route('catalogue.directory.index', 'branches'))->assertOk()->assertSee('own-branch')->assertDontSee('other-branch');
        $this->get(route('catalogue.directory.edit', ['branches', $two]))->assertNotFound();
        $this->get(route('catalogue.directory.index', 'courses'))->assertForbidden();
        $this->get(route('catalogue.sessions.create'))->assertForbidden();
        $this->get(route('catalogue.reports.index'))->assertOk()
            ->assertViewHas('items', fn ($items): bool => $items->pluck('id')->all() === [$one]);
        $this->get(route('catalogue.reports.export', ['dataset' => 'students', 'branch' => $two]))->assertNotFound();
        $csv = $this->get(route('catalogue.reports.export', ['dataset' => 'students', 'branch' => $one]))
            ->assertOk()->assertDownload('students.csv')->streamedContent();

        $this->assertStringContainsString("'@Local Student", $csv);
        $this->assertSame(route('catalogue.reports.index'), session()->previousUrl());
        $this->assertStringNotContainsString('Other Student', $csv);
        $this->assertDatabaseHas('audit_events', ['action' => 'catalogue.report_exported', 'actor_id' => $manager->id, 'subject_id' => $one]);
    }

    public function test_office_can_copy_a_published_local_image_but_sees_validation_for_an_external_or_archived_link(): void
    {
        $this->seed();
        Storage::fake('portal_media');
        $entry = PortalEntry::factory()->published()->create(['kind' => PortalSection::Gallery]);
        $file = UploadedFile::fake()->image('source.png');
        $source = $entry->assets()->create(['storage_key' => $file->store('test', 'portal_media'), 'media_type' => 'image/png']);
        $this->asVerifiedOffice($this->staff('admin'));
        $course = ['code' => 'photo-link', 'title_bn' => 'ছবির কোর্স', 'title_en' => 'Photo link course', 'position' => 0, 'is_active' => true];

        $this->postJson(route('catalogue.directory.store', 'courses'), $course + ['photo_url' => 'https://example.test/image.png'])
            ->assertUnprocessable()->assertJsonValidationErrors('photo_url');
        $this->post(route('catalogue.directory.store', 'courses'), $course + ['photo_url' => route('portal.media', $source)])
            ->assertRedirect();
        $copy = PortalAsset::query()->whereKeyNot($source->id)->sole();
        Storage::disk('portal_media')->assertExists([$source->storage_key, $copy->storage_key]);
        $this->assertNotSame($source->storage_key, $copy->storage_key);
        $entry->update(['archived_at' => now()]);
        $id = DB::table('courses')->sole()->id;
        $this->putJson(route('catalogue.directory.update', ['courses', $id]), $course + ['photo_url' => route('portal.media', $source)])
            ->assertUnprocessable()->assertJsonValidationErrors('photo_url');
        Storage::disk('portal_media')->assertExists($copy->storage_key);
    }

    public function test_only_staff_with_training_catalogue_permission_can_open_the_office_pages(): void
    {
        $this->seed();
        $this->get(route('catalogue.sessions.index'))->assertRedirectToRoute('office.login');
        $this->asVerifiedOffice($this->staff('portal-editor'));

        $this->get(route('catalogue.sessions.index'))->assertForbidden();
        $this->get(route('catalogue.reports.index'))->assertForbidden();
        $this->get('/admin/catalogue/directory/users')->assertNotFound();
    }

    /** @return array<string, string|int> */
    private function place(string $code): array
    {
        return ['code' => $code, 'name_en' => ucwords(str_replace('-', ' ', $code)), 'name_bn' => 'নমুনা স্থান', 'position' => 1];
    }

    private function staff(string $role, ?int $branch = null): User
    {
        $user = User::factory()->create();
        $data = ['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id')];
        if ($branch === null) {
            DB::table('role_user')->insert($data);
        } else {
            DB::table('branch_role_user')->insert($data + ['branch_id' => $branch]);
        }

        return $user;
    }
}
