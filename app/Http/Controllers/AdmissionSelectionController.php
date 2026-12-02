<?php

namespace App\Http\Controllers;

use App\Support\AccountAccess;
use App\Support\AdmissionCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdmissionSelectionController extends Controller
{
    public function __construct(private AdmissionCatalogue $catalogue, private AccountAccess $access) {}

    public function show(Request $request): View
    {
        abort_unless($this->access->hasGlobalRole($request->user(), 'student'), 403);
        $selection = $request->session()->get('admission_selection');
        if ($request->boolean('change') || ($selection['owner_id'] ?? null) !== $request->user()->id) {
            return $this->choices($request);
        }
        try {
            $choice = $this->catalogue->validateSelection($request->user(), $selection);
            if ($choice['form_version_id'] !== $selection['form_version_id']) {
                throw ValidationException::withMessages(['offering_id' => __('catalogue.selection_expired')]);
            }
        } catch (ValidationException) {
            $request->session()->forget('admission_selection');

            return $this->choices($request, expired: true);
        }
        $selection = [
            'branch' => DB::table('branches')->find($choice['branch_id']),
            'course' => DB::table('courses')->find($choice['course_id']),
            'session' => DB::table('admission_sessions')->find($choice['session_id']),
            'batch' => $choice['batch_id'] !== null ? DB::table('batches')->find($choice['batch_id']) : null,
        ];

        return view('portal.admission-selection', compact('selection'));
    }

    private function choices(Request $request, bool $expired = false): View
    {
        $offerings = $this->catalogue->openOfferings()
            ->where('admission_offerings.branch_id', $request->user()->primary_branch_id)
            ->whereColumn('admission_offerings.capacity', '>', 'admission_offerings.reserved_seats')
            ->whereExists(DB::table('admission_form_versions')->select('id')
                ->whereColumn('admission_session_id', 'admission_sessions.id')->where('published_at', '<=', now()))
            ->orderBy('admission_sessions.closes_at')->orderBy('courses.position')->orderBy('admission_offerings.id')
            ->paginate(8, [
                'admission_offerings.id', 'admission_offerings.branch_id', 'admission_offerings.course_id', 'admission_offerings.admission_session_id',
                'courses.code as course_code', 'courses.title_bn as course_bn', 'courses.title_en as course_en',
                'admission_sessions.title_bn as session_bn', 'admission_sessions.title_en as session_en',
            ])->withQueryString();
        $batches = DB::table('batches')->whereIn('admission_offering_id', $offerings->pluck('id'))->where('is_active', true)
            ->select('batches.*')->selectSub($this->catalogue->occupiedBatchSeats()->whereColumn('batch_id', 'batches.id')->selectRaw('COUNT(*)'), 'occupied')
            ->orderBy('id')->get()->groupBy('admission_offering_id');

        return view('portal.admission-selection', ['selection' => null, 'expired' => $expired, 'offerings' => $offerings, 'batches' => $batches]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->access->hasGlobalRole($user, 'student'), 403);
        $data = $request->validate([
            'offering_id' => ['required', 'integer', 'min:1'], 'branch_id' => ['required', 'integer', 'min:1'],
            'course_id' => ['required', 'integer', 'min:1'], 'session_id' => ['required', 'integer', 'min:1'],
            'batch_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $choice = $this->catalogue->validateSelection($user, array_map(fn ($value): ?int => $value === null ? null : (int) $value, $data));
        $request->session()->put('admission_selection', ['owner_id' => $user->id] + $choice);

        return to_route('account.admission-selection');
    }
}
