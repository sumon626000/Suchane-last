<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Support\AccountAccess;
use App\Support\AdmissionWorkflow;
use App\Support\ApplicationPayments;
use App\Support\EbtDrafts;
use App\Support\EbtFields;
use App\Support\EbtPolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EbtApplicationController extends Controller
{
    public function __construct(private EbtDrafts $drafts, private EbtFields $fields, private AdmissionWorkflow $workflow, private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $this->drafts->requireStudent($request->user());
        $drafts = Application::query()->where('applicant_id', $request->user()->id)
            ->where(fn ($query) => $query->where('status', 'draft')->orWhereNotNull('submitted_at'))->latest('id')->paginate(12);

        return view('ebt.index', compact('drafts'));
    }

    public function start(Request $request): RedirectResponse
    {
        $draft = $this->drafts->start($request->user(), $request->session()->get('admission_selection') ?? []);

        return to_route('account.ebt.edit', $draft->id);
    }

    public function submit(Request $request, int $application): RedirectResponse|JsonResponse
    {
        $this->drafts->owned($application, $request->user());
        $data = $request->validate([
            'submission' => ['required', 'in:initial,correction'],
            'review_revision' => ['required_if:submission,correction', 'nullable', 'integer', 'min:1'],
        ]);
        $submitted = $this->workflow->submit($request->user(), $application, $data['submission'], isset($data['review_revision']) ? (int) $data['review_revision'] : null);
        $confirmation = route('account.ebt.preview', $submitted->id);

        return $request->expectsJson()
            ? response()->json(['reference' => $submitted->tracking_number, 'redirect' => $confirmation])
            : redirect()->to($confirmation)->with('success', __('workflow.confirmed'));
    }

    public function edit(Request $request, int $application): View
    {
        $draft = $this->drafts->owned($application, $request->user());
        $policy = EbtPolicy::forApplication($draft);
        $editable = $this->drafts->canEdit($draft, $request->user(), $policy);
        $data = $draft->encrypted_form_data ?? [];
        $documents = $this->drafts->documents($draft);
        $districts = DB::table('districts')->orderBy('position')->orderBy('id')->get(['id', 'name_bn', 'name_en']);
        $upazilas = DB::table('upazilas')->orderBy('position')->orderBy('id')->get(['id', 'district_id', 'name_bn', 'name_en']);
        $revision = $this->drafts->revision($draft);

        return view('ebt.edit', compact('draft', 'policy', 'editable', 'data', 'documents', 'districts', 'upazilas', 'revision'));
    }

    public function update(Request $request, int $application): RedirectResponse|JsonResponse
    {
        $this->drafts->owned($application, $request->user());
        $input = $request->validate([
            'intent' => ['required', 'in:save,review,submit'], 'revision' => ['required', 'string', 'size:64'],
            'fields' => ['required', 'array'],
        ]);
        $review = $input['intent'] === 'review';
        $submit = $input['intent'] === 'submit';
        $checkBeforeSubmission = $review || $submit;
        $draft = DB::transaction(function () use ($request, $application, $input, $review, $checkBeforeSubmission): Application {
            $actor = $request->user();
            $draft = $this->drafts->owned($application, $actor, lock: true);
            DB::table('admission_sessions')->where('id', $draft->admission_session_id)->lockForUpdate()->first();
            $policy = EbtPolicy::forApplication($draft);
            $this->drafts->requireEditable($draft, $actor, $policy);
            if (! hash_equals($this->drafts->revision($draft), $input['revision'])) {
                throw ValidationException::withMessages(['revision' => __('ebt.stale_edit')]);
            }
            $saved = $draft->encrypted_form_data ?? [];
            $data = $this->fields->validate($input['fields'], $saved, $policy, $checkBeforeSubmission);
            if ($checkBeforeSubmission) {
                $request->validate(['consent' => ['accepted']], ['consent.accepted' => __('ebt.consent_required')]);
                $this->workflow->requireDocuments($draft, $policy, $data);
            }
            $snapshot = $draft->admission_snapshot ?? [];
            $snapshot['age_reference_date'] = $policy->ageReference;
            $draft->forceFill([
                'encrypted_form_data' => $data,
                'admission_snapshot' => $snapshot,
                'consented_at' => $checkBeforeSubmission ? now() : ($data === $saved ? $draft->consented_at : null),
            ])->save();
            $this->access->audit($checkBeforeSubmission ? 'ebt.form_checked' : 'ebt.draft_saved', $actor, resource: 'applications', resourceId: $application);

            return $draft;
        }, 3);

        $message = __('ebt.saved');
        if ($submit) {
            $correction = $draft->status === 'correction_requested';
            $draft = $this->workflow->submit(
                $request->user(),
                $draft->id,
                $correction ? 'correction' : 'initial',
                $correction ? $this->workflow->latestAction($draft) : null,
            );
            $message = __('workflow.confirmed');
        }
        $target = route($review || $submit ? 'account.ebt.preview' : 'account.ebt.edit', $draft->id);
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message, 'revision' => $this->drafts->revision($draft),
                'age' => $draft->encrypted_form_data['age'] ?? null, 'ready' => $draft->consented_at !== null,
                'redirect' => $review || $submit ? $target : null,
            ]);
        }

        return redirect()->to($target)->with('success', $message);
    }

    public function preview(Request $request, int $application, ApplicationPayments $payments): View
    {
        $draft = $this->drafts->owned($application, $request->user());
        $policy = EbtPolicy::forApplication($draft);
        $data = $draft->encrypted_form_data ?? [];
        $documents = $this->drafts->documents($draft);
        $history = $draft->submitted_at ? $this->workflow->history($draft) : collect();
        $delivery = $draft->submitted_at ? DB::table('notification_deliveries')->where('recipient_user_id', $draft->applicant_id)
            ->whereIn('delivery_key', $history->whereIn('prior_status', ['draft', 'correction_requested'])->pluck('id')->map(fn (int $id): string => 'application-student:'.$id))
            ->latest('id')->value('status') : null;
        $payment = $payments->summary($draft);

        return view('ebt.preview', compact('draft', 'policy', 'data', 'documents', 'history', 'payment', 'delivery'));
    }
}
