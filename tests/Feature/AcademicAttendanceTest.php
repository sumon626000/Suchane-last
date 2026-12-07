<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AcademicAttendanceTest extends TestCase
{
    use CreatesEbtIntake, RefreshDatabase;

    public function test_profile_contact_and_password_changes_require_reauthentication_and_keep_the_current_session(): void
    {
        $fixture = $this->intake();
        $student = $fixture['student'];
        $other = $this->ebtStudent($fixture['branch']);
        $version = $student->auth_version;
        $this->account($student);
        $this->get('/student/profile')->assertOk();
        $route = route('account.profile.update');
        $fields = ['name' => 'Updated Student', 'email' => 'UPDATED@example.test', 'mobile' => '+৮৮০১৮১২৩৪৫৬৭৮'];
        $this->putJson($route, $fields)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->postJson('/student/profile', $fields)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson($route, array_replace($fields, ['mobile' => $other->mobile, 'current_password' => 'password']))
            ->assertUnprocessable()->assertJsonValidationErrors('mobile');
        $password = '705823';
        $this->put($route, $fields + ['current_password' => 'password', 'password' => $password, 'password_confirmation' => $password])->assertRedirect();
        $this->get(route('account.dashboard'))->assertOk()->assertSeeText('Updated Student');
        $student->refresh();
        $this->assertSame('updated@example.test', $student->email);
        $this->assertSame('01812345678', $student->mobile);
        $this->assertSame($version + 1, $student->auth_version);
        $this->assertTrue(Hash::check($password, $student->password));
    }

    public function test_trainer_manual_changes_are_scoped_to_batch_and_visible_to_student_and_in_csv(): void
    {
        $fixture = $this->roster();
        $trainer = $fixture['trainer'];
        $unassigned = $fixture['unassigned'];
        $student = $fixture['student'];
        $batch = $fixture['batch'];
        $date = today('Asia/Dhaka')->toDateString();
        $url = route('attendance.store', $batch);
        $fields = ['date' => $date, 'slot' => 1, 'marks' => [$student->id => 'present']];
        $this->account($unassigned)->get(route('attendance.index', $batch))->assertNotFound();
        $this->postJson($url, $fields)->assertNotFound();
        $this->postJson(route('attendance.open', $batch), ['slot' => 1, 'minutes' => 15, 'late_after' => 5])->assertNotFound();
        $this->account($trainer)->get(route('attendance.trainer'))->assertOk()->assertSeeText('Assigned cohort')->assertDontSeeText('Other cohort');
        $this->get(route('attendance.index', $batch))->assertOk()->assertSeeText($student->name);
        $this->postJson($url, array_replace($fields, ['marks' => [$unassigned->id => 'present']]))
            ->assertUnprocessable()->assertJsonValidationErrors('marks');
        $this->post($url, $fields)->assertRedirect();
        $this->post($url, $fields)->assertRedirect();
        $this->post($url, array_replace($fields, ['marks' => [$student->id => 'late']]))->assertRedirect();
        $this->assertDatabaseCount('attendance_marks', 1);
        $this->assertDatabaseCount('attendance_changes', 2);
        $this->assertDatabaseHas('attendance_changes', ['actor_id' => $trainer->id, 'previous_status' => 'present', 'resulting_status' => 'late']);
        $this->get(route('attendance.index', ['batch' => $batch, 'date' => $date]))->assertSeeText('Attendance correction history');
        $this->account($student)->get(route('account.dashboard'))->assertOk()->assertSeeText('Late')->assertSeeText('Sample course')
            ->assertViewHas('attendanceRate', 100);
        $this->account($fixture['outsider'])->get(route('account.dashboard'))->assertOk()->assertDontSeeText('Sample course');
        $this->office($fixture['branch']);
        $filter = ['batch' => $batch, 'from' => $date, 'to' => $date, 'status' => 'late'];
        $this->get(route('office.attendance.report', $filter))->assertOk()->assertSeeText($student->name);
        $csv = $this->get(route('office.attendance.export', $filter))->assertDownload('attendance.csv')->streamedContent();
        $this->assertStringContainsString($student->name, $csv);
        $this->assertStringContainsString('Late', $csv);
        $this->get(route('office.attendance.report', array_replace($filter, ['status' => 'present'])))->assertDontSeeText($student->name);
    }

    public function test_qr_rejects_wrong_cohort_and_old_tokens_and_records_time_once(): void
    {
        $this->freezeTime();
        $fixture = $this->roster();
        $batch = $fixture['batch'];
        $params = ['slot' => 1, 'minutes' => 15, 'late_after' => 5];
        $this->account($fixture['trainer'])->post(route('attendance.open', $batch), $params)->assertRedirect();
        $session = DB::table('attendance_sessions')->first();
        $first = Crypt::decryptString($session->encrypted_code);
        $this->assertSame(hash('sha256', $first), $session->check_in_digest);
        $attendancePage = route('attendance.index', $batch);
        $this->get($attendancePage)->assertOk();
        $png = $this->get(route('attendance.qr', $batch))->assertOk()->assertHeader('Content-Type', 'image/png')->getContent();
        $this->assertSame($attendancePage, session()->previousUrl());
        $this->assertStringStartsWith("\x89PNG", $png);
        $this->account($fixture['outsider'])->postJson(route('attendance.check'), ['token' => $first])
            ->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->account($fixture['trainer'])->post(route('attendance.open', $batch), $params)->assertRedirect();
        $active = Crypt::decryptString(DB::table('attendance_sessions')->first()->encrypted_code);
        $this->account($fixture['student'])->postJson(route('attendance.check'), ['token' => $first])->assertUnprocessable();
        $this->get(route('attendance.capture', $active))->assertRedirect(route('attendance.scan'));
        $this->get(route('attendance.scan'))->assertOk()->assertSee($active);
        $this->travel(6)->minutes();
        $this->post(route('attendance.check'), ['token' => $active])->assertRedirect();
        $this->post(route('attendance.check'), ['token' => $active])->assertRedirect();
        $this->assertDatabaseCount('attendance_marks', 1);
        $this->assertDatabaseHas('attendance_marks', ['student_id' => $fixture['student']->id, 'source' => 'qr', 'status' => 'late']);
        $this->travel(10)->minutes();
        $this->postJson(route('attendance.check'), ['token' => $active])->assertUnprocessable();
        $this->account($fixture['trainer'])->get(route('attendance.qr', $batch))->assertNotFound();
    }

    public function test_qr_issued_by_reassigned_trainer_is_invalid_and_unrelated_branch_report_is_empty(): void
    {
        $fixture = $this->roster();
        $batch = $fixture['batch'];
        $this->account($fixture['trainer'])->post(route('attendance.open', $batch), ['slot' => 1, 'minutes' => 15, 'late_after' => 5])->assertRedirect();
        $active = Crypt::decryptString(DB::table('attendance_sessions')->first()->encrypted_code);
        $this->office($fixture['branch']);
        $edit = route('catalogue.batches.update', [$fixture['session'], $fixture['offering'], $batch]);
        $assignment = ['code' => 'assigned', 'title_bn' => 'বরাদ্দ ব্যাচ', 'title_en' => 'Assigned cohort', 'capacity' => 10, 'is_active' => true];
        $this->put($edit, $assignment + ['trainer_id' => $fixture['unassigned']->id])->assertRedirect();
        $this->assertDatabaseHas('attendance_sessions', ['batch_id' => $batch, 'check_in_digest' => null]);
        $this->account($fixture['student'])->postJson(route('attendance.check'), ['token' => $active])->assertUnprocessable();
        $this->account($fixture['trainer'])->get(route('attendance.qr', $batch))->assertNotFound();
        $this->account($fixture['unassigned'])->get(route('attendance.qr', $batch))->assertNotFound();
        $this->office($fixture['branch']);
        $this->put($edit, $assignment + ['trainer_id' => $fixture['trainer']->id])->assertRedirect();
        $this->account($fixture['student'])->postJson(route('attendance.check'), ['token' => $active])->assertUnprocessable();
        $other = DB::table('branches')->insertGetId(['code' => 'other-campus', 'name_bn' => 'অন্য শাখা', 'name_en' => 'Other campus']);
        $this->office($other);
        $this->get(route('office.attendance.report', ['branch' => $fixture['branch']]))->assertNotFound();
        $this->get(route('office.attendance.export', ['branch' => $fixture['branch']]))->assertNotFound();
        $this->assertDatabaseCount('attendance_marks', 0);
    }

    private function roster(): array
    {
        $fixture = $this->intake();
        $trainer = $this->trainer($fixture['branch']);
        $unassigned = $this->trainer($fixture['branch']);
        $batch = DB::table('batches')->insertGetId([
            'admission_offering_id' => $fixture['offering'], 'trainer_id' => $trainer->id, 'code' => 'assigned',
            'title_bn' => 'বরাদ্দ ব্যাচ', 'title_en' => 'Assigned cohort', 'capacity' => 10, 'is_active' => true,
        ]);
        $other = DB::table('batches')->insertGetId([
            'admission_offering_id' => $fixture['offering'], 'trainer_id' => $unassigned->id, 'code' => 'other',
            'title_bn' => 'অন্য ব্যাচ', 'title_en' => 'Other cohort', 'capacity' => 10, 'is_active' => true,
        ]);
        $outsider = $this->ebtStudent($fixture['branch']);
        foreach ([[$fixture['student'], $batch], [$outsider, $other]] as [$student, $assigned]) {
            Application::factory()->forOffering($fixture['offering'], $fixture['session'], $fixture['version'])->create([
                'applicant_id' => $student->id, 'batch_id' => $assigned, 'status' => 'approved',
                'tracking_number' => 'ST-ATTEND-'.$student->id, 'submitted_at' => now(),
            ]);
        }

        return $fixture + compact('trainer', 'unassigned', 'batch', 'outsider');
    }

    private function trainer(int $branch): User
    {
        $user = User::factory()->create(['primary_branch_id' => $branch])->refresh();
        DB::table('role_user')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('code', 'trainer')->value('id')]);

        return $user;
    }

    private function account(User $actor): self
    {
        return $this->actingAs($actor, 'web')->withSession(['web_auth_version' => $actor->auth_version, 'preferred_language' => 'en']);
    }

    private function office(int $branch): void
    {
        $user = User::factory()->create()->forceFill(['office_mfa_secret' => 'TEST', 'office_mfa_last_step' => 1]);
        $user->save();
        DB::table('branch_role_user')->insert([
            'user_id' => $user->id, 'branch_id' => $branch, 'role_id' => DB::table('roles')->where('code', 'branch-manager')->value('id'),
        ]);
        $this->actingAs($user->refresh(), 'office')->withSession(['office_auth_version' => $user->auth_version, 'preferred_language' => 'en']);
    }
}
