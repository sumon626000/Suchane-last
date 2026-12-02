<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AcademicAttendance;
use App\Support\AccountAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReportController extends Controller
{
    public function __construct(private AcademicAttendance $attendance, private AccountAccess $access) {}

    public function index(Request $request): View
    {
        [$query, $scope] = $this->filtered($request);
        $branches = DB::table('branches')->when($scope !== null, fn ($builder) => $builder->whereIn('id', $scope))
            ->orderBy('position')->get(['id', 'name_bn', 'name_en']);
        $batches = $this->attendance->batches()->when($scope !== null, fn ($builder) => $builder->whereIn('branches.id', $scope))
            ->orderBy('batches.title_en')->get(['batches.id', 'batches.title_bn as name_bn', 'batches.title_en as name_en',
                'courses.id as course_id', 'courses.title_bn as course_bn', 'courses.title_en as course_en']);
        $courses = $batches->unique('course_id')->map(fn ($batch) => (object) ['id' => $batch->course_id, 'name_bn' => $batch->course_bn, 'name_en' => $batch->course_en]);
        $totals = (clone $query)->select('attendance_marks.status')->selectRaw('count(*) as total')
            ->groupBy('attendance_marks.status')->pluck('total', 'status');
        $items = $this->columns($query)->paginate(30)->withQueryString();

        return view('academic.report', compact('items', 'totals', 'branches', 'batches', 'courses'));
    }

    public function export(Request $request): StreamedResponse
    {
        [$query] = $this->filtered($request);
        $records = $this->columns($query);
        $this->access->audit('attendance.exported', $request->user(), resource: 'attendance_marks');

        return response()->streamDownload(function () use ($records): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, __('academic.csv_columns'), escape: '');
            $locale = app()->isLocale('en') ? 'en' : 'bn';
            foreach ($records->cursor() as $item) {
                $values = [$item->session_date, $item->slot, $item->student, $item->{'branch_'.$locale}, $item->{'course_'.$locale}, $item->{'batch_'.$locale},
                    __('academic.'.$item->status), __('academic.'.$item->source)];
                fputcsv($stream, array_map(fn (mixed $value): mixed => is_string($value) && preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $value) ? "'".$value : $value, $values), escape: '');
            }
            fclose($stream);
        }, 'attendance.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): array
    {
        $actor = $request->user();
        $scope = $this->access->permits($actor, 'reports.read') ? null : $this->access->branchesWithPermission($actor, 'reports.read');
        abort_if($scope === [], 403);
        $data = $request->validate([
            'branch' => ['nullable', 'integer', 'min:1'], 'course' => ['nullable', 'integer', 'min:1'],
            'batch' => ['nullable', 'integer', 'min:1'],
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('from'), 'after_or_equal:from')],
            'status' => ['nullable', Rule::in(AcademicAttendance::Statuses)],
        ]);
        if ($scope !== null && isset($data['branch'])) {
            abort_unless(in_array((int) $data['branch'], $scope, true), 404);
        }
        $query = $this->attendance->records()->join('users', 'users.id', '=', 'attendance_marks.student_id')
            ->when($scope !== null, fn ($builder) => $builder->whereIn('branches.id', $scope))
            ->when(isset($data['from']), fn ($builder) => $builder->where('attendance_sessions.session_date', '>=', $data['from']))
            ->when(isset($data['to']), fn ($builder) => $builder->where('attendance_sessions.session_date', '<=', $data['to']));
        foreach (['branch' => 'branches.id', 'course' => 'courses.id', 'batch' => 'batches.id', 'status' => 'attendance_marks.status'] as $filter => $column) {
            if (isset($data[$filter])) {
                $query->where($column, $data[$filter]);
            }
        }

        return [$query, $scope];
    }

    private function columns(Builder $query): Builder
    {
        return $query->select(['users.name as student', 'attendance_sessions.session_date', 'attendance_sessions.slot',
            'attendance_marks.status', 'attendance_marks.source', 'branches.name_bn as branch_bn', 'branches.name_en as branch_en',
            'courses.title_bn as course_bn', 'courses.title_en as course_en', 'batches.title_bn as batch_bn', 'batches.title_en as batch_en'])
            ->latest('attendance_sessions.session_date')->latest('attendance_marks.id');
    }
}
