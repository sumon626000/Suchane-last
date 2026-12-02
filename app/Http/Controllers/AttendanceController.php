<?php

namespace App\Http\Controllers;

use App\Support\AcademicAttendance;
use App\Support\AccountAccess;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function __construct(private AcademicAttendance $attendance, private AccountAccess $access) {}

    public function trainer(Request $request): View
    {
        $batches = $this->attendance->trainerBatches($request->user())->orderBy('batches.id')
            ->get(['batches.id', 'batches.title_bn', 'batches.title_en', 'courses.title_bn as course_bn', 'courses.title_en as course_en',
                'branches.name_bn as branch_bn', 'branches.name_en as branch_en']);

        return view('academic.trainer', compact('batches'));
    }

    public function index(Request $request, int $batch): View
    {
        $group = $this->attendance->batchForTrainer($request->user(), $batch);
        $parameters = $this->parameters($request);
        $date = $parameters['date'] ?? today('Asia/Dhaka')->toDateString();
        $slot = (int) ($parameters['slot'] ?? 1);
        $session = DB::table('attendance_sessions')->where(['batch_id' => $batch, 'session_date' => $date, 'slot' => $slot])
            ->first(['id', 'check_in_closes_at']);
        $roster = $this->attendance->eligible($batch)->orderBy('users.name')->orderBy('users.id')->paginate(100, ['users.id', 'users.name'])->withQueryString();
        $marks = DB::table('attendance_marks')->where('attendance_session_id', $session?->id)
            ->whereIn('student_id', $roster->pluck('id'))->pluck('status', 'student_id');
        $history = $session ? DB::table('attendance_changes')->join('attendance_marks', 'attendance_marks.id', '=', 'attendance_changes.attendance_mark_id')
            ->join('users as student', 'student.id', '=', 'attendance_marks.student_id')->join('users as actor', 'actor.id', '=', 'attendance_changes.actor_id')
            ->where('attendance_marks.attendance_session_id', $session->id)->whereNotNull('attendance_changes.previous_status')->latest('attendance_changes.id')
            ->paginate(20, ['student.name as student', 'actor.name as actor', 'attendance_changes.previous_status', 'attendance_changes.resulting_status', 'attendance_changes.created_at'], 'history_page')->withQueryString() : null;
        $code = $this->attendance->currentCode($request->user(), $batch, $date, $slot);

        return view('academic.attendance', compact('group', 'date', 'slot', 'roster', 'marks', 'code', 'session', 'history'));
    }

    public function store(Request $request, int $batch): RedirectResponse
    {
        $this->attendance->batchForTrainer($request->user(), $batch);
        $parameters = $this->parameters($request, required: true);
        $data = $request->validate(['marks' => ['required', 'array', 'max:100'], 'marks.*' => ['nullable', Rule::in(AcademicAttendance::Statuses)]]);
        $marks = array_filter($data['marks'], fn ($status) => $status !== null);
        if ($marks === [] || count(array_filter(array_keys($marks), fn ($id) => is_int($id) && $id > 0)) !== count($marks)) {
            throw ValidationException::withMessages(['marks' => __('academic.mark_required')]);
        }
        $this->attendance->mark($request->user(), $batch, $parameters['date'], (int) $parameters['slot'], $marks);

        return to_route('attendance.index', ['batch' => $batch] + $parameters)->with('success', __('academic.saved'));
    }

    public function open(Request $request, int $batch): RedirectResponse
    {
        $this->attendance->batchForTrainer($request->user(), $batch);
        $data = $request->validate([
            'slot' => ['required', 'integer', 'between:1,20'], 'minutes' => ['required', 'integer', 'between:2,90'],
            'late_after' => ['required', 'integer', 'min:0', 'lt:minutes'],
        ]);
        $this->attendance->open($request->user(), $batch, (int) $data['slot'], (int) $data['minutes'], (int) $data['late_after']);

        return to_route('attendance.index', ['batch' => $batch, 'slot' => $data['slot']])->with('success', __('academic.qr_opened'));
    }

    public function close(Request $request, int $batch): RedirectResponse
    {
        $this->attendance->batchForTrainer($request->user(), $batch);
        $data = $request->validate(['slot' => ['required', 'integer', 'between:1,20']]);
        $this->attendance->close($request->user(), $batch, (int) $data['slot']);

        return to_route('attendance.index', ['batch' => $batch, 'slot' => $data['slot']])->with('success', __('academic.qr_closed'));
    }

    public function qr(Request $request, int $batch, QrCode $qr): Response
    {
        $parameters = $this->parameters($request);
        $code = $this->attendance->currentCode($request->user(), $batch, $parameters['date'] ?? today('Asia/Dhaka')->toDateString(), (int) ($parameters['slot'] ?? 1));
        abort_unless($code, 404);
        $url = rtrim(config('app.url'), '/').route('attendance.capture', $code, absolute: false);

        return response($qr->png($url), headers: ['Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store']);
    }

    public function capture(Request $request, string $token): RedirectResponse
    {
        $request->session()->put('attendance_scan', $token);
        $user = Auth::guard('web')->user();

        return to_route($user && $this->access->sessionMatches($request, $user, 'web') ? 'attendance.scan' : 'login');
    }

    public function scan(Request $request): View
    {
        abort_unless($this->access->hasGlobalRole($request->user(), 'student'), 403);

        return view('academic.scan', ['code' => $request->session()->get('attendance_scan')]);
    }

    public function checkIn(Request $request): RedirectResponse
    {
        abort_unless($this->access->hasGlobalRole($request->user(), 'student'), 403);
        $input = $request->validate(['token' => ['required', 'string', 'max:160']]);
        $token = strtolower(trim($input['token']));
        $expectedOrigin = preg_quote(rtrim(strtolower(config('app.url')), '/'), '#');
        $token = preg_replace('#^(?:'.$expectedOrigin.')?/a/#', '', $token);
        if (! preg_match('/^[a-f0-9]{32}$/D', $token)) {
            throw ValidationException::withMessages(['token' => __('academic.invalid_code')]);
        }
        $status = $this->attendance->checkIn($request->user(), $token);
        $request->session()->forget('attendance_scan');

        return to_route('attendance.scan')->with('success', __('academic.checked', ['status' => __('academic.'.$status)]));
    }

    private function parameters(Request $request, bool $required = false): array
    {
        $presence = $required ? 'required' : 'nullable';

        return $request->validate([
            'date' => [$presence, 'date_format:Y-m-d', 'before_or_equal:'.today('Asia/Dhaka')->toDateString()],
            'slot' => [$presence, 'integer', 'between:1,20'],
        ]);
    }
}
