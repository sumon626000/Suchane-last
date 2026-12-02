<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountAccess;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogueReportsController extends Controller
{
    public function __construct(private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $branches = $this->branches($request);
        $items = $this->totals(clone $branches)->paginate(20)->withQueryString();
        $options = $this->branches($request, filter: false)->orderBy('branches.name_en')->get(['branches.id', 'branches.name_bn', 'branches.name_en']);

        return view('catalogue-admin.reports', ['items' => $items, 'options' => $options, 'selected' => $request->integer('branch')]);
    }

    public function export(Request $request, string $dataset): StreamedResponse
    {
        $branches = $this->branches($request);
        $branchIds = (clone $branches)->select('branches.id');
        $query = match ($dataset) {
            'students' => $this->students()->whereIn('users.primary_branch_id', $branchIds)
                ->join('branches', 'branches.id', '=', 'users.primary_branch_id')->select('users.id', 'users.name', 'branches.code', 'users.is_active')
                ->orderBy('users.id'),
            'applications' => $this->applications()->whereIn('admission_offerings.branch_id', $branchIds)
                ->join('branches', 'branches.id', '=', 'admission_offerings.branch_id')->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
                ->select('applications.id', 'applications.tracking_number', 'branches.code as branch', 'courses.code as course', 'applications.status', 'applications.submitted_at')
                ->orderBy('applications.id'),
            'totals' => $this->totals($branches),
        };
        $headings = __('catalogue.headings_'.$dataset);

        $this->access->audit('catalogue.report_exported', $request->user(), resource: $dataset, resourceId: $request->integer('branch') ?: null);

        return response()->streamDownload(function () use ($query, $headings): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, $headings, escape: '');
            foreach ($query->cursor() as $row) {
                $values = array_map(static function (mixed $value): mixed {
                    if (is_string($value) && preg_match('/^(?:[\t\r\n]|\s*[=+@-])/u', $value)) {
                        return "'".$value;
                    }

                    return $value;
                }, (array) $row);
                fputcsv($stream, $values, escape: '');
            }
            fclose($stream);
        }, $dataset.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function branches(Request $request, bool $filter = true): Builder
    {
        $actor = $request->user();
        $global = $this->access->permits($actor, 'reports.read');
        $scope = $this->access->branchesWithPermission($actor, 'reports.read');
        abort_unless($global || $scope !== [], 403);
        $query = DB::table('branches')->when(! $global, fn ($builder) => $builder->whereIn('branches.id', $scope));
        if ($filter) {
            $data = $request->validate(['branch' => ['nullable', 'integer', 'min:1']]);
            if (isset($data['branch'])) {
                $query->where('branches.id', $data['branch']);
                abort_unless((clone $query)->exists(), 404);
            }
        }

        return $query;
    }

    private function totals(Builder $branches): Builder
    {
        return $branches->select('branches.id', 'branches.code', 'branches.name_bn', 'branches.name_en')
            ->selectSub($this->students()->selectRaw('COUNT(*)')->whereColumn('users.primary_branch_id', 'branches.id'), 'student_total')
            ->selectSub($this->applications()->selectRaw('COUNT(*)')->whereColumn('admission_offerings.branch_id', 'branches.id'), 'application_total')
            ->orderBy('branches.position')->orderBy('branches.id');
    }

    private function students(): Builder
    {
        return DB::table('users')->join('role_user', 'role_user.user_id', '=', 'users.id')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.code', 'student');
    }

    private function applications(): Builder
    {
        return DB::table('applications')->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id');
    }
}
