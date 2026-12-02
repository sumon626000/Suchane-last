<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\PortalEntry;
use App\Models\User;
use App\Support\AccountApiTokens;
use App\Support\PortalSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApiContractTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_public_course_and_notice_shapes_match_legacy_types_and_visibility(): void
    {
        $this->getJson('/api/courses')->assertExactJson(['data' => []]);
        $this->getJson('/api/notices')->assertExactJson(['data' => []]);
        $fixture = $this->intake(stipends: ['female' => 22000, 'male' => 19050]);
        DB::table('admission_sessions')->where('id', $fixture['session'])->update([
            'opens_at' => now()->subDay(), 'closes_at' => now()->addDays(2),
        ]);
        DB::table('admission_offerings')->where('id', $fixture['offering'])->update(['reserved_seats' => 4]);
        DB::table('courses')->where('id', $fixture['course'])->update(['level' => 'Level 2', 'duration_bn' => 'তিন মাস', 'duration_en' => 'Three months']);
        $first = ['kind' => PortalSection::Notices, 'slug' => 'first', 'title_bn' => 'প্রথম', 'title_en' => 'First'];
        PortalEntry::create($first + ['published_at' => now()->subDay()]);
        PortalEntry::create(array_replace($first, ['slug' => 'newer', 'title_en' => 'Newer', 'published_at' => now(), 'details' => ['notice_type' => 'exam']]));
        PortalEntry::create(array_replace($first, ['slug' => 'future', 'title_en' => 'Future', 'published_at' => now()->addDay()]));
        PortalEntry::create(array_replace($first, ['slug' => 'draft', 'title_en' => 'Draft']));
        $course = $this->getJson('/api/courses')->assertOk()->json('data.0');
        $this->assertSame([
            'id' => $fixture['course'], 'name_bn' => 'নমুনা কোর্স', 'name_en' => 'Sample course', 'level' => 'Level 2',
            'duration_bn' => 'তিন মাস', 'duration_en' => 'Three months', 'seats_total' => 20, 'seats_available' => 16,
            'fee' => '895.50', 'stipend_male' => '190.50', 'stipend_female' => '220.00',
            'application_deadline' => now('Asia/Dhaka')->addDays(2)->toDateString().'T00:00:00.000000Z',
        ], $course);
        $notices = $this->getJson('/api/notices')->assertOk()->assertJsonCount(2, 'data')->json('data');
        $this->assertSame(['id', 'title_bn', 'title_en', 'body_bn', 'body_en', 'type', 'published_at'], array_keys($notices[0]));
        $this->assertSame(['Newer', 'First'], array_column($notices, 'title_en'));
        $this->assertSame('exam', $notices[0]['type']);
    }

    public function test_admin_application_contract_accepts_only_eligible_scoped_bearers_and_filters_records(): void
    {
        $fixture = $this->intake();
        $student = $fixture['student'];
        $sample = Application::factory()->forOffering($fixture['offering'], $fixture['session'], $fixture['version'])->create([
            'applicant_id' => $student->id, 'status' => 'submitted', 'submitted_at' => now(), 'tracking_number' => 'ST-EXAMPLE',
            'encrypted_form_data' => ['applicant_bn' => 'পরীক্ষার্থী', 'mobile' => '01711112222', 'identity_number' => 'PII-FIXTURE'],
        ]);
        Application::factory()->forOffering($fixture['offering'], $fixture['session'], $fixture['version'])->create();
        Application::factory()->forOffering($fixture['offering'], $fixture['session'], $fixture['version'])->create([
            'status' => 'under_review', 'submitted_at' => now(),
        ]);
        $this->getJson('/api/admin/applications')->assertUnauthorized();
        $this->withToken(app(AccountApiTokens::class)->issue($student, false, now()->addHour(), 'Student', []))
            ->getJson('/api/admin/applications')->assertForbidden();
        $manager = $this->office('branch-manager', $fixture['branch']);
        $this->withToken(app(AccountApiTokens::class)->issue($manager, true, now()->addHour(), 'Branch', AccountApiTokens::OfficeAbilities))
            ->getJson('/api/admin/applications')->assertForbidden();
        $admin = $this->office('admin');
        $token = app(AccountApiTokens::class)->issue($admin, true, now()->addHour(), 'Admissions', ['applications.read']);
        $this->withToken($token)->getJson('/api/admin/stats')->assertForbidden();
        $this->getJson('/api/admin/applications?status=approved')->assertExactJson(['data' => []]);
        $this->getJson('/api/admin/applications?status=pending')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sample->id)->assertJsonPath('data.0.application_no', 'ST-EXAMPLE')
            ->assertJsonPath('data.0.full_name', 'পরীক্ষার্থী')->assertJsonPath('data.0.mobile', '01711112222')
            ->assertJsonPath('data.0.status', 'pending')->assertJsonPath('data.0.course.name_bn', 'নমুনা কোর্স')
            ->assertJsonPath('data.0.user.id', $student->id)->assertDontSee('PII-FIXTURE');
        $this->assertNotNull(DB::table('account_api_tokens')->where('token_digest', hash('sha256', $token))->value('last_used_at'));
        $stats = app(AccountApiTokens::class)->issue($admin, true, now()->addHour(), 'Reports', ['stats.read']);
        $this->withToken($stats)->getJson('/api/admin/stats')->assertOk()
            ->assertJsonPath('applications', 2)->assertJsonPath('pending', 1);
        $admin->forceFill(['is_active' => false])->save();
        $this->withToken($token)->getJson('/api/admin/applications')->assertUnauthorized();
    }

    public function test_office_manages_own_tokens_and_never_reloads_the_plaintext(): void
    {
        $this->seed();
        $admin = $this->office('admin');
        $this->actingAs($admin, 'office')->withSession(['office_auth_version' => $admin->auth_version]);
        $this->getJson('/api/admin/stats')->assertUnauthorized();
        $payload = ['label' => 'Office Test', 'hours' => 2, 'abilities' => ['stats.read'], 'current_password' => 'password'];
        $this->postJson(route('office.api-tokens.store'), array_replace($payload, ['current_password' => 'wrong']))
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $page = $this->post(route('office.api-tokens.store'), $payload)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        preg_match('/<code[^>]+data-token-secret[^>]*>([a-f0-9]{64})<\/code>/', $page->getContent(), $issued);
        $this->assertArrayHasKey(1, $issued);
        $token = DB::table('account_api_tokens')->sole();
        $this->assertSame(hash('sha256', $issued[1]), $token->token_digest);
        $this->get(route('office.api-tokens.index'))->assertOk()->assertDontSee($issued[1]);
        $this->withToken($issued[1])->getJson('/api/admin/stats')->assertOk()
            ->assertJsonStructure(['courses', 'students', 'applications', 'pending', 'branches', 'certificates']);
        $this->getJson('/api/admin/applications')->assertForbidden();
        $this->delete(route('office.api-tokens.destroy', $token->id))->assertRedirect();
        $this->getJson('/api/admin/stats')->assertUnauthorized();
        $this->assertNotNull(DB::table('account_api_tokens')->where('id', $token->id)->value('revoked_at'));
    }

    private function office(string $role, ?int $branch = null): User
    {
        $user = User::factory()->create()->forceFill(['office_mfa_secret' => 'TEST', 'office_mfa_last_step' => 1]);
        $user->save();
        $grant = ['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', $role)->value('id')];
        if ($branch) {
            DB::table('branch_role_user')->insert($grant + ['branch_id' => $branch]);
        } else {
            DB::table('role_user')->insert($grant);
        }

        return $user->refresh();
    }
}
