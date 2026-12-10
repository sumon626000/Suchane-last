<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Support\AcademicAttendance;
use App\Support\AccountAccess;
use App\Support\TrainingCertificates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __invoke(Request $request, AcademicAttendance $attendance, AccountAccess $access, TrainingCertificates $trainingCertificates): View
    {
        $student = $request->user();
        abort_unless($access->hasGlobalRole($student, 'student'), 403);
        $notifications = DB::table('notification_deliveries')->where('recipient_user_id', $student->id)
            ->latest('id')->paginate(10, ['id', 'event_code', 'created_at', 'read_at'], 'notifications_page')
            ->withQueryString()->fragment('my-notifications');
        $deadlines = DB::table('applications')->join('admission_sessions', 'admission_sessions.id', '=', 'applications.admission_session_id')
            ->where('applications.applicant_id', $student->id)->whereIn('applications.status', ['draft', 'correction_requested'])
            ->orderBy('admission_sessions.closes_at')->get(['applications.id', 'applications.status', 'admission_sessions.closes_at']);
        $own = Application::query()->where('applicant_id', $student->id)
            ->where(fn ($query) => $query->where('status', 'draft')->orWhereNotNull('submitted_at'));
        $counts = (clone $own)->select('status')->selectRaw('count(*) as total')->groupBy('status')->pluck('total', 'status');
        $applications = $own->latest('applications.id')->paginate(8, ['applications.*'], 'applications_page')
            ->withQueryString()->fragment('my-applications');
        $receipts = DB::table('payment_receipts')->whereIn('application_id', $applications->pluck('id'))->pluck('receipt_number', 'application_id');
        $branch = DB::table('branches')->find($student->primary_branch_id);
        $ownMarks = $attendance->records()->where('attendance_marks.student_id', $student->id);
        $totals = (clone $ownMarks)->select(['courses.id', 'courses.title_bn', 'courses.title_en', 'attendance_marks.status'])
            ->selectRaw('count(*) as total')->groupBy('courses.id', 'courses.title_bn', 'courses.title_en', 'attendance_marks.status')
            ->orderBy('courses.id')->get()->groupBy('id');
        $marks = $ownMarks->latest('attendance_sessions.session_date')->latest('attendance_marks.id')->paginate(12,
            ['attendance_sessions.session_date', 'attendance_sessions.slot', 'attendance_marks.status', 'courses.title_bn', 'courses.title_en'], 'attendance_page')
            ->withQueryString()->fragment('my-attendance');
        $attendanceCounts = $totals->flatten(1)->groupBy('status')->map->sum('total');
        $attendanceTotal = $attendanceCounts->sum();
        $attendanceRate = $attendanceTotal
            ? (int) round(100 * ($attendanceCounts->get('present', 0) + $attendanceCounts->get('late', 0)) / $attendanceTotal)
            : null;
        $certificates = $trainingCertificates->issuedFor($student)->latest('issued_at')->orderByDesc('id')
            ->paginate(8, ['certificate_number', 'issued_at', 'verification_code', 'certificate_snapshot'], 'certificates_page')
            ->withQueryString()->fragment('my-certificates');

        return view('academic.student', compact(
            'student', 'counts', 'applications', 'branch', 'receipts', 'totals', 'marks', 'certificates', 'attendanceCounts', 'attendanceRate', 'notifications', 'deadlines',
        ));
    }

    public function readNotification(Request $request, int $notification): RedirectResponse
    {
        $row = DB::table('notification_deliveries')->where('recipient_user_id', $request->user()->id)->find($notification);
        abort_if($row === null, 404);
        DB::table('notification_deliveries')->where('id', $row->id)->whereNull('read_at')->update(['read_at' => now()]);

        return to_route('account.dashboard');
    }
}
