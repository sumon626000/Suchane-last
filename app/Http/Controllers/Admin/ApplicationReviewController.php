<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\EbtDocumentController;
use App\Models\User;
use App\Support\AccountAccess;
use App\Support\AdmissionWorkflow;
use App\Support\EbtDrafts;
use App\Support\EbtPolicy;
use App\Support\LocalizedValues;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationReviewController extends Controller
{
    public function __construct(private AdmissionWorkflow $workflow, private EbtDrafts $drafts, private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $query = $this->records($request);
        $scope = $this->workflow->branches($request->user());
        $branches = DB::table('branches')->when($scope !== null, fn ($query) => $query->whereIn('id', $scope))
            ->orderBy('position')->get(['id', 'name_bn', 'name_en']);
        $offerings = DB::table('admission_offerings')->when($scope !== null, fn ($query) => $query->whereIn('branch_id', $scope));
        $courses = DB::table('courses')->whereIn('id', (clone $offerings)->select('course_id'))->orderBy('title_en')->get(['id', 'title_bn', 'title_en']);
        $sessions = DB::table('admission_sessions')->whereIn('id', $offerings->select('admission_session_id'))->latest('opens_at')->get(['id', 'title_bn', 'title_en']);
        $applications = $query->paginate(20)->withQueryString();
        $reviewers = User::query()->where('is_active', true)->get()->filter(function (User $user) use ($scope): bool {
            $branches = $this->workflow->branches($user);

            return $branches === null || ($branches !== [] && ($scope === null || array_intersect($scope, $branches) !== []));
        });
        $workload = $this->records($request)->whereIn('applications.status', ['pending', 'submitted', 'verified', 'under_review'])
            ->select('applications.assigned_reviewer_id')->selectRaw('count(*) as total')
            ->reorder()->groupBy('applications.assigned_reviewer_id')->pluck('total', 'applications.assigned_reviewer_id');

        return view('ebt.office-index', compact('applications', 'branches', 'courses', 'sessions', 'reviewers', 'workload'));
    }

    public function assign(Request $request, int $application): RedirectResponse
    {
        $data = $request->validate([
            'reviewer' => ['present', 'nullable', 'integer', 'exists:users,id'],
            'previous_reviewer' => ['present', 'nullable', 'integer'],
        ]);
        DB::transaction(function () use ($request, $application, $data): void {
            $draft = $this->workflow->officeApplication($request->user(), $application, lock: true);
            if ((int) $draft->assigned_reviewer_id !== (int) $data['previous_reviewer']) {
                throw ValidationException::withMessages(['reviewer' => __('review.assignment_changed')]);
            }
            if ($data['reviewer'] !== null) {
                $reviewer = User::query()->where('is_active', true)->findOrFail($data['reviewer']);
                $this->workflow->officeApplication($reviewer, $application);
            }
            $draft->forceFill(['assigned_reviewer_id' => $data['reviewer']])->save();
            $this->access->audit('admission.assigned', $request->user(), resource: 'applications', resourceId: $application);
        });

        return to_route('office.applications.index')->with('success', __('portal.saved'));
    }

    public function show(Request $request, int $application): View
    {
        $draft = $this->workflow->officeApplication($request->user(), $application);
        $policy = EbtPolicy::forApplication($draft);
        $data = $draft->encrypted_form_data ?? [];
        $documents = $this->drafts->documents($draft);
        $history = $this->workflow->history($draft);
        $transitions = AdmissionWorkflow::transitions($draft->status);
        $revision = (int) ($history->first()?->id ?? 0);
        $privateNote = $draft->encrypted_private_review_note === null ? '' : Crypt::decryptString($draft->encrypted_private_review_note);
        $this->access->audit('admission.review_opened', $request->user(), resource: 'applications', resourceId: $application);

        return view('ebt.preview', compact('draft', 'policy', 'data', 'documents', 'history', 'transitions', 'revision', 'privateNote') + ['office' => true]);
    }

    public function privateNote(Request $request, int $application): RedirectResponse
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:2000'], 'previous_note' => ['nullable', 'string', 'max:2000']]);
        DB::transaction(function () use ($request, $application, $data): void {
            $draft = $this->workflow->officeApplication($request->user(), $application, lock: true);
            $previous = $draft->encrypted_private_review_note === null ? '' : Crypt::decryptString($draft->encrypted_private_review_note);
            if ($previous !== ($data['previous_note'] ?? '')) {
                throw ValidationException::withMessages(['note' => __('review.note_changed')]);
            }
            $draft->forceFill(['encrypted_private_review_note' => filled($data['note'] ?? null) ? Crypt::encryptString($data['note']) : null])->save();
            $this->access->audit('admission.private_note_saved', $request->user(), resource: 'applications', resourceId: $application);
        });

        return to_route('office.applications.show', $application)->with('success', __('portal.saved'));
    }

    public function document(Request $request, int $application, int $document, EbtDocumentController $files): Response
    {
        $this->workflow->officeApplication($request->user(), $application);
        $response = $files->fileResponse($application, $document);
        $this->access->audit('admission.document_opened', $request->user(), resource: 'application_documents', resourceId: $document);

        return $response;
    }

    public function update(Request $request, int $application): RedirectResponse
    {
        $this->workflow->officeApplication($request->user(), $application);
        $data = $request->validate([
            'status' => ['required', Rule::in(AdmissionWorkflow::Statuses)],
            'revision' => ['required', 'integer', 'min:0'],
            'note' => ['required_if:status,cancelled,correction_requested', 'nullable', 'string', 'max:1000'],
            'correction_items' => ['nullable', 'string', 'max:500', 'prohibited_unless:status,correction_requested'],
        ], ['note.required_if' => __('workflow.reason_required')]);
        $note = $data['note'] ?? null;
        if (filled($data['correction_items'] ?? null)) {
            $note = trim($data['correction_items'])."\n\n".$note;
        }
        $this->workflow->review($request->user(), $application, $data['status'], $note, (int) $data['revision']);

        return to_route('office.applications.show', $application)->with('success', __('workflow.review_saved'));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->records($request);
        $this->access->audit('admission.review_exported', $request->user(), resource: 'applications');

        return response()->streamDownload(function () use ($query): void {
            $stream = fopen('php://output', 'wb');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, __('workflow.export_columns'), escape: '');
            foreach ($query->cursor() as $row) {
                fputcsv($stream, [
                    preg_match('/^[A-Z0-9-]+$/D', $row->tracking_number ?? '') ? ltrim($row->tracking_number, '-') : '—',
                    __('workflow.'.AdmissionWorkflow::status($row->status)),
                    $row->branch_code, $row->course_code, $row->submitted_at,
                ], escape: '');
            }
            fclose($stream);
        }, 'applications.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function records(Request $request): Builder
    {
        $scope = $this->workflow->branches($request->user());
        abort_if($scope === [], 403);
        $filter = $request->validate([
            'reference' => ['nullable', 'string', 'max:48', 'regex:/^[A-Za-z0-9-]+$/D'],
            'student' => ['nullable', 'string', 'max:120', "regex:/^[\p{L}\p{M}\p{N} .()+'’\-]+$/uD"],
            'branch' => ['nullable', 'integer', 'min:1'],
            'session' => ['nullable', 'integer', 'min:1'],
            'course' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', Rule::in(AdmissionWorkflow::Statuses)],
            'assigned' => ['nullable', 'in:mine,unassigned'],
        ]);
        if ($scope !== null && isset($filter['branch'])) {
            abort_unless(in_array((int) $filter['branch'], $scope, true), 404);
        }
        $query = DB::table('applications')->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id')
            ->join('branches', 'branches.id', '=', 'admission_offerings.branch_id')
            ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
            ->join('admission_sessions', 'admission_sessions.id', '=', 'applications.admission_session_id')
            ->join('users', 'users.id', '=', 'applications.applicant_id')
            ->whereNotNull('applications.submitted_at')
            ->when($scope !== null, fn ($query) => $query->whereIn('branches.id', $scope))
            ->when(isset($filter['branch']), fn ($query) => $query->where('branches.id', $filter['branch']))
            ->when(isset($filter['session']), fn ($query) => $query->where('admission_sessions.id', $filter['session']))
            ->when(isset($filter['course']), fn ($query) => $query->where('courses.id', $filter['course']))
            ->when(isset($filter['reference']), fn ($query) => $query->where('applications.tracking_number', 'like', strtoupper($filter['reference']).'%'));
        if (isset($filter['student'])) {
            $student = LocalizedValues::normalizeDigits($filter['student']);
            $mobile = $this->access->mobile($student);
            $query->where(fn ($query) => $query->where('users.name', 'like', '%'.$student.'%')->orWhere('users.mobile', $mobile));
        }
        if (isset($filter['status'])) {
            $statuses = match ($filter['status']) {
                'pending' => ['pending', 'submitted'],
                'verified' => ['verified', 'under_review'],
                default => [$filter['status']],
            };
            $query->whereIn('applications.status', $statuses);
        }
        if (($filter['assigned'] ?? null) === 'mine') {
            $query->where('applications.assigned_reviewer_id', $request->user()->id);
        } elseif (($filter['assigned'] ?? null) === 'unassigned') {
            $query->whereNull('applications.assigned_reviewer_id');
        }

        return $query->latest('applications.id')->select(['applications.id', 'applications.assigned_reviewer_id', 'applications.tracking_number', 'applications.status', 'applications.submitted_at',
            'branches.code as branch_code', 'branches.name_bn as branch_bn', 'branches.name_en as branch_en',
            'courses.code as course_code', 'courses.title_bn as course_bn', 'courses.title_en as course_en', 'users.name as student_name']);
    }
}
