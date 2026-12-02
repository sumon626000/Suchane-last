<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountAccess;
use App\Support\AdmissionCatalogue;
use App\Support\LocalizedValues;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use stdClass;

class AdmissionCatalogueController extends Controller
{
    public function __construct(private AdmissionCatalogue $catalogue, private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $scope = $this->scope($request);
        $sessions = DB::table('admission_sessions')->when($scope !== null, fn ($query) => $query->whereIn('id',
            DB::table('admission_offerings')->select('admission_session_id')->whereIn('branch_id', $scope),
        ))->orderByDesc('opens_at')->orderByDesc('id')->paginate(20);
        $global = $scope === null;

        return view('catalogue-admin.sessions', compact('sessions', 'global'));
    }

    public function create(Request $request): View
    {
        $this->requireGlobal($request);

        return view('catalogue-admin.session-form', ['admissionSession' => null]);
    }

    public function show(Request $request, int $session): View
    {
        $scope = $this->scope($request);
        $admissionSession = $this->sessionRecord($request, $session);
        $global = $scope === null;
        $offers = DB::table('admission_offerings as offers')->join('branches', 'branches.id', '=', 'offers.branch_id')
            ->join('courses', 'courses.id', '=', 'offers.course_id')->where('offers.admission_session_id', $session)
            ->when($scope !== null, fn ($query) => $query->whereIn('offers.branch_id', $scope))
            ->orderBy('branches.position')->orderBy('courses.position')->orderBy('offers.id')
            ->get(['offers.*', 'branches.name_bn', 'branches.name_en', 'courses.title_bn', 'courses.title_en']);
        $versions = $global ? DB::table('admission_form_versions')->where('admission_session_id', $session)->orderByDesc('version')->get() : collect();
        $branches = DB::table('branches')->where('is_active', true)->when($scope !== null, fn ($query) => $query->whereIn('id', $scope))
            ->orderBy('position')->orderBy('id')->get();
        $courses = DB::table('courses')->where('is_active', true)->orderBy('position')->orderBy('id')->get();

        return view('catalogue-admin.session', compact('admissionSession', 'global', 'offers', 'versions', 'branches', 'courses'));
    }

    public function edit(Request $request, int $session): View
    {
        $this->requireGlobal($request);
        $admissionSession = $this->sessionRecord($request, $session);

        return view('catalogue-admin.session-form', compact('admissionSession'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireGlobal($request);

        return $this->saveSession($request, null);
    }

    public function update(Request $request, int $session): RedirectResponse
    {
        $this->requireGlobal($request);

        return $this->saveSession($request, $this->sessionRecord($request, $session));
    }

    public function publication(Request $request, int $session): RedirectResponse
    {
        $this->requireGlobal($request);
        $action = $request->validate(['publication' => ['required', 'in:publish,archive']])['publication'];
        DB::transaction(function () use ($request, $session, $action): void {
            $admissionSession = $this->sessionRecord($request, $session, lock: true);
            if ($action === 'publish') {
                $ready = DB::table('admission_offerings as offers')->join('branches', 'branches.id', '=', 'offers.branch_id')
                    ->join('courses', 'courses.id', '=', 'offers.course_id')->where('offers.admission_session_id', $session)
                    ->where('offers.is_active', true)->where('branches.is_active', true)->where('courses.is_active', true)->exists();
                if (! $ready || ! $this->catalogue->latestPublishedForm($session) || $admissionSession->closes_at <= now()->toDateTimeString()) {
                    throw ValidationException::withMessages(['publication' => __('catalogue.publish_requirements')]);
                }
            }

            DB::table('admission_sessions')->where('id', $session)->update([
                'published_at' => $action === 'publish' ? ($admissionSession->published_at ?? now()) : $admissionSession->published_at,
                'archived_at' => $action === 'archive' ? now() : null, 'updated_at' => now(),
            ]);
            $this->access->audit('catalogue.session_'.$action, $request->user(), resource: 'admission_sessions', resourceId: $session);
        }, 3);

        return $this->saved($session);
    }

    public function storeVersion(Request $request, int $session): RedirectResponse
    {
        $this->requireGlobal($request);
        $this->normalize($request, ['min_age', 'max_age']);
        $data = $request->validate([
            'declaration_bn' => ['required', 'string', 'max:12000'],
            'declaration_en' => ['required', 'string', 'max:12000'],
            'eligibility_bn' => ['nullable', 'required_with:eligibility_en', 'string', 'max:3000'],
            'eligibility_en' => ['nullable', 'required_with:eligibility_bn', 'string', 'max:3000'],
            'min_age' => ['nullable', 'integer', 'between:0,100'],
            'max_age' => ['nullable', 'integer', 'between:0,100'],
            'identity_document' => ['required', 'in:nid,nid_or_birth'],
            'identity_sides' => ['nullable', 'in:single,front_back'],
            'education_document' => ['required', 'boolean'],
            'passport_submission' => ['nullable', 'in:physical,online'],
            'citizenship_submission' => ['nullable', 'in:physical,online'],
            'bank_required_for_stipend' => ['nullable', 'boolean'],
            'extra_documents_bn' => ['nullable', 'required_with:extra_documents_en', 'string', 'max:3000'],
            'extra_documents_en' => ['nullable', 'required_with:extra_documents_bn', 'string', 'max:3000'],
            'document_due_bn' => ['nullable', 'required_with:document_due_en', 'string', 'max:600'],
            'document_due_en' => ['nullable', 'required_with:document_due_bn', 'string', 'max:600'],
        ]);
        if (isset($data['max_age'], $data['min_age']) && (int) $data['min_age'] > (int) $data['max_age']) {
            throw ValidationException::withMessages(['max_age' => __('catalogue.age_order')]);
        }

        DB::transaction(function () use ($request, $session, $data): void {
            $admissionSession = $this->sessionRecord($request, $session, lock: true);
            if (isset($data['min_age']) || isset($data['max_age'])) {
                if ($admissionSession->age_reference_date === null) {
                    throw ValidationException::withMessages(['min_age' => __('catalogue.age_reference_required')]);
                }
            }
            $versions = DB::table('admission_form_versions');
            $sequence = ((int) (clone $versions)->where('admission_session_id', $session)->max('version')) + 1;
            $rules = Arr::only($data, ['eligibility_bn', 'eligibility_en', 'min_age', 'max_age']);
            foreach (['min_age', 'max_age'] as $field) {
                if (isset($rules[$field])) {
                    $rules[$field] = (int) $rules[$field];
                }
            }
            $id = $versions->insertGetId([
                'admission_session_id' => $session, 'version' => $sequence,
                'declaration_bn' => $data['declaration_bn'], 'declaration_en' => $data['declaration_en'],
                'document_rules' => json_encode([
                    'photo' => ['required' => true, 'width_px' => 300, 'height_px' => 300],
                    'signature' => ['required' => true, 'width_px' => 100, 'height_px' => 80],
                    'identity_document' => $data['identity_document'], 'education_document' => $request->boolean('education_document'),
                    'identity_sides' => $data['identity_sides'] ?? 'single',
                    'passport_submission' => $data['passport_submission'] ?? 'physical',
                    'citizenship_submission' => $data['citizenship_submission'] ?? 'physical',
                    'bank_required_for_stipend' => $request->boolean('bank_required_for_stipend', true),
                    ...Arr::only($data, ['extra_documents_bn', 'extra_documents_en', 'document_due_bn', 'document_due_en']),
                ], JSON_THROW_ON_ERROR),
                'field_rules' => json_encode($rules, JSON_THROW_ON_ERROR),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->access->audit('catalogue.version_saved', $request->user(), resource: 'admission_form_versions', resourceId: $id);
        }, 3);

        return $this->saved($session);
    }

    public function publishVersion(Request $request, int $session, int $version): RedirectResponse
    {
        $this->requireGlobal($request);
        DB::transaction(function () use ($request, $session, $version): void {
            $admissionSession = $this->sessionRecord($request, $session, lock: true);
            $query = DB::table('admission_form_versions')->where('admission_session_id', $session)->where('id', $version);
            $form = (clone $query)->first();
            abort_unless($form, 404);
            if ($form->published_at !== null) {
                return;
            }
            $latest = $this->catalogue->latestPublishedForm($session);
            if ($latest && $latest->version >= $form->version) {
                throw ValidationException::withMessages(['version' => __('catalogue.version_outdated')]);
            }
            $rules = json_decode($form->field_rules ?? '{}', true, flags: JSON_THROW_ON_ERROR);
            if ((isset($rules['min_age']) || isset($rules['max_age'])) && $admissionSession->age_reference_date === null) {
                throw ValidationException::withMessages(['version' => __('catalogue.age_reference_required')]);
            }
            $query->update(['published_at' => now(), 'updated_at' => now()]);
            $this->access->audit('catalogue.version_published', $request->user(), resource: 'admission_form_versions', resourceId: $version);
        }, 3);

        return $this->saved($session);
    }

    public function offering(Request $request, int $session, int $offering): View
    {
        $admissionSession = $this->sessionRecord($request, $session);
        $offer = $this->offeringRecord($request, $session, $offering);
        $branch = DB::table('branches')->find($offer->branch_id);
        $course = DB::table('courses')->find($offer->course_id);
        $trainers = $this->trainers($offer->branch_id)->where('users.is_active', true)->orderBy('users.name')->get(['users.id', 'users.name']);
        $batches = DB::table('batches')->where('admission_offering_id', $offering)->orderBy('id')->get();
        $trainerNames = DB::table('users')->whereIn('id', $batches->pluck('trainer_id')->filter())->pluck('name', 'id');

        return view('catalogue-admin.offering', compact('admissionSession', 'offer', 'branch', 'course', 'trainers', 'batches', 'trainerNames'));
    }

    public function storeOffering(Request $request, int $session): RedirectResponse
    {
        $this->sessionRecord($request, $session);

        return $this->saveOffering($request, $session, null);
    }

    public function updateOffering(Request $request, int $session, int $offering): RedirectResponse
    {
        $this->sessionRecord($request, $session);

        return $this->saveOffering($request, $session, $this->offeringRecord($request, $session, $offering));
    }

    public function storeBatch(Request $request, int $session, int $offering): RedirectResponse
    {
        return $this->saveBatch($request, $session, $offering, null);
    }

    public function updateBatch(Request $request, int $session, int $offering, int $batch): RedirectResponse
    {
        return $this->saveBatch($request, $session, $offering, $batch);
    }

    private function saveSession(Request $request, ?stdClass $admissionSession): RedirectResponse
    {
        $data = $request->validate([
            'code' => [...$this->codeRules(40), Rule::unique('admission_sessions')->ignore($admissionSession?->id)],
            'title_bn' => ['required', 'string', 'max:160'], 'title_en' => ['required', 'string', 'max:160'],
            'opens_at' => ['required', 'date_format:Y-m-d\TH:i'],
            'closes_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:opens_at'],
            'age_reference_date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $data['opens_at'] = AdmissionCatalogue::inputDate($data['opens_at']);
        $data['closes_at'] = AdmissionCatalogue::inputDate($data['closes_at']);
        $data['age_reference_date'] ??= null;
        try {
            $id = DB::transaction(function () use ($request, $admissionSession, $data): int {
                $table = DB::table('admission_sessions');
                if ($admissionSession) {
                    $locked = $this->sessionRecord($request, $admissionSession->id, lock: true);
                    if ($locked->age_reference_date !== null && $data['age_reference_date'] !== $locked->age_reference_date
                        && DB::table('admission_form_versions')->where('admission_session_id', $admissionSession->id)->whereNotNull('published_at')->exists()) {
                        throw ValidationException::withMessages(['age_reference_date' => __('catalogue.age_reference_locked')]);
                    }
                    $table->where('id', $admissionSession->id)->update($data + ['updated_at' => now()]);
                    $id = $admissionSession->id;
                } else {
                    $id = $table->insertGetId($data + ['created_at' => now(), 'updated_at' => now()]);
                }
                $this->access->audit('catalogue.session_saved', $request->user(), resource: 'admission_sessions', resourceId: $id);

                return $id;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('catalogue.duplicate_code')]);
        }

        return $this->saved($id);
    }

    private function saveOffering(Request $request, int $session, ?stdClass $offer): RedirectResponse
    {
        $money = ['fee', 'stipend_male', 'stipend_female', 'stipend_third_gender'];
        $this->normalize($request, [...$money, 'capacity']);
        $amount = 'regex:/^(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,2})?$/D';
        $data = $request->validate([
            'branch_id' => $offer ? ['prohibited'] : ['required', 'integer'],
            'course_id' => $offer ? ['prohibited'] : ['required', 'integer'],
            'capacity' => ['required', 'integer', 'between:1,50000'], 'is_active' => ['required', 'boolean'],
            'fee' => ['required', $amount],
            'payment_timing' => ['sometimes', 'required', 'in:after_submission,after_approval'],
            'payment_instructions_bn' => ['nullable', 'string', 'max:1200'],
            'payment_instructions_en' => ['nullable', 'string', 'max:1200'],
            'stipend_male' => ['nullable', $amount], 'stipend_female' => ['nullable', $amount], 'stipend_third_gender' => ['nullable', $amount],
        ]);
        $branchId = $offer->branch_id ?? (int) $data['branch_id'];
        $courseId = $offer->course_id ?? (int) $data['course_id'];
        $this->catalogue->authorizeBranch($request->user(), $branchId);
        $stipends = [];
        foreach (array_slice($money, 1) as $field) {
            if (isset($data[$field])) {
                $stipends[substr($field, 8)] = AdmissionCatalogue::minorUnits($data[$field]);
            }
        }
        try {
            $id = DB::transaction(function () use ($request, $session, $offer, $branchId, $courseId, $stipends, $data): int {
                $this->sessionRecord($request, $session, lock: true);
                $branch = DB::table('branches')->where('id', $branchId)->lockForUpdate()->first();
                $course = DB::table('courses')->where('id', $courseId)->lockForUpdate()->first();
                if (! $branch || ((! $offer || $data['is_active']) && ! $branch->is_active)) {
                    throw ValidationException::withMessages(['branch_id' => __('catalogue.branch_inactive')]);
                }
                if (! $course || ((! $offer || $data['is_active']) && ! $course->is_active)) {
                    throw ValidationException::withMessages(['course_id' => __('catalogue.course_inactive')]);
                }
                $table = DB::table('admission_offerings');
                $values = [
                    'capacity' => $data['capacity'], 'fee_minor' => AdmissionCatalogue::minorUnits($data['fee']),
                    'stipend_rules' => $stipends ? json_encode($stipends, JSON_THROW_ON_ERROR) : null,
                    'is_active' => $data['is_active'], 'updated_at' => now(),
                ];
                foreach (['payment_timing', 'payment_instructions_bn', 'payment_instructions_en'] as $field) {
                    if (array_key_exists($field, $data)) {
                        $values[$field] = $data[$field];
                    }
                }
                if ($offer) {
                    $locked = $this->offeringRecord($request, $session, $offer->id, lock: true);
                    $allocated = DB::table('batches')->where('admission_offering_id', $locked->id)->where('is_active', true)->sum('capacity');
                    if ($data['capacity'] < max($allocated, $locked->reserved_seats)) {
                        throw ValidationException::withMessages(['capacity' => __('catalogue.capacity_floor')]);
                    }
                    $table->where('id', $locked->id)->update($values);
                    $id = $locked->id;
                } else {
                    $id = $table->insertGetId($values + [
                        'admission_session_id' => $session, 'branch_id' => $branchId, 'course_id' => $courseId, 'created_at' => now(),
                    ]);
                }
                $this->access->audit('catalogue.offering_saved', $request->user(), resource: 'admission_offerings', resourceId: $id);

                return $id;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['course_id' => __('catalogue.duplicate_offering')]);
        }

        return to_route('catalogue.offerings.show', [$session, $id])->with('success', __('portal.saved'));
    }

    private function saveBatch(Request $request, int $session, int $offering, ?int $batch): RedirectResponse
    {
        $offer = $this->offeringRecord($request, $session, $offering);
        $this->normalize($request, ['capacity']);
        $data = $request->validate([
            'code' => [...$this->codeRules(32), Rule::unique('batches')->where('admission_offering_id', $offering)->ignore($batch)],
            'title_bn' => ['required', 'string', 'max:160'], 'title_en' => ['required', 'string', 'max:160'],
            'schedule_bn' => ['nullable', 'required_with:schedule_en', 'string', 'max:2000'],
            'schedule_en' => ['nullable', 'required_with:schedule_bn', 'string', 'max:2000'],
            'trainer_id' => ['nullable', 'integer'], 'capacity' => ['required', 'integer', 'between:1,50000'],
            'is_active' => ['required', 'boolean'],
        ]);
        $data['trainer_id'] ??= null;
        try {
            DB::transaction(function () use ($request, $session, $offering, $batch, $offer, $data): void {
                $admissionSession = $this->sessionRecord($request, $session, lock: true);
                $locked = $this->offeringRecord($request, $session, $offering, lock: true);
                $table = DB::table('batches')->where('admission_offering_id', $offering);
                $current = null;
                if ($batch !== null) {
                    $current = (clone $table)->where('id', $batch)->lockForUpdate()->first() ?? abort(404);
                }
                $branchActive = DB::table('branches')->where('id', $locked->branch_id)->where('is_active', true)->exists();
                $courseActive = DB::table('courses')->where('id', $locked->course_id)->where('is_active', true)->exists();
                if ($data['is_active'] && (! $locked->is_active || ! $branchActive || ! $courseActive || $admissionSession->archived_at !== null)) {
                    throw ValidationException::withMessages(['is_active' => __('catalogue.offering_unavailable')]);
                }
                if ($data['trainer_id'] && ! $this->trainers($offer->branch_id)->where('users.id', $data['trainer_id'])->where('users.is_active', true)->exists()) {
                    throw ValidationException::withMessages(['trainer_id' => __('catalogue.trainer_wrong_branch')]);
                }
                $occupied = $batch === null ? 0 : $this->catalogue->occupiedBatchSeats()->where('batch_id', $batch)->count();
                $allocated = (clone $table)->where('is_active', true)->when($batch !== null, fn ($query) => $query->where('id', '<>', $batch))->sum('capacity');
                if ($data['capacity'] < $occupied || $data['capacity'] > $locked->capacity
                    || ($data['is_active'] && $allocated + $data['capacity'] > $locked->capacity)) {
                    throw ValidationException::withMessages(['capacity' => __('catalogue.batch_capacity_invalid')]);
                }
                if ($batch !== null) {
                    $table->where('id', $batch)->update($data + ['updated_at' => now()]);
                    if (! $data['is_active'] || (int) $current->trainer_id !== (int) $data['trainer_id']) {
                        DB::table('attendance_sessions')->where('batch_id', $batch)->whereNotNull('check_in_digest')->update([
                            'check_in_digest' => null, 'encrypted_code' => null, 'check_in_opened_by' => null,
                            'check_in_closes_at' => now(), 'updated_at' => now(),
                        ]);
                    }
                    $id = $batch;
                } else {
                    $id = $table->insertGetId($data + ['admission_offering_id' => $offering, 'created_at' => now(), 'updated_at' => now()]);
                }
                $this->access->audit('catalogue.batch_saved', $request->user(), resource: 'batches', resourceId: $id);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('catalogue.duplicate_code')]);
        }

        return to_route('catalogue.offerings.show', [$session, $offering])->with('success', __('portal.saved'));
    }

    /** @return list<int>|null */
    private function scope(Request $request): ?array
    {
        $scope = $this->catalogue->branchScope($request->user());
        abort_if($scope === [], 403);

        return $scope;
    }

    private function requireGlobal(Request $request): void
    {
        abort_unless($this->catalogue->global($request->user()), 403);
    }

    private function sessionRecord(Request $request, int $id, bool $lock = false): stdClass
    {
        $scope = $this->scope($request);
        $query = DB::table('admission_sessions')->where('id', $id)
            ->when($scope !== null, fn ($builder) => $builder->whereIn('id', DB::table('admission_offerings')->select('admission_session_id')->whereIn('branch_id', $scope)));
        $admissionSession = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($admissionSession, 404);

        return $admissionSession;
    }

    private function offeringRecord(Request $request, int $session, int $id, bool $lock = false): stdClass
    {
        $query = DB::table('admission_offerings')->where('admission_session_id', $session)->where('id', $id);
        $offer = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_unless($offer, 404);
        $this->catalogue->authorizeBranch($request->user(), $offer->branch_id);

        return $offer;
    }

    private function trainers(int $branch): Builder
    {
        return DB::table('users')->join('role_user', 'role_user.user_id', '=', 'users.id')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.code', 'trainer')->where('users.primary_branch_id', $branch);
    }

    /** @return list<string> */
    private function codeRules(int $limit): array
    {
        return ['bail', 'required', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', 'max:'.$limit];
    }

    /** @param list<string> $fields */
    private function normalize(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => LocalizedValues::normalizeDigits(trim($request->input($field)))]);
            }
        }
    }

    private function saved(int $session): RedirectResponse
    {
        return to_route('catalogue.sessions.show', $session)->with('success', __('portal.saved'));
    }
}
