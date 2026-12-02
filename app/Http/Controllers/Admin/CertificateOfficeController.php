<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Support\AccountAccess;
use App\Support\CertificatePdf;
use App\Support\TrainingCertificates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class CertificateOfficeController extends Controller
{
    public function __construct(private TrainingCertificates $certificates, private AccountAccess $access) {}

    public function index(Request $request): View
    {
        $data = $request->validate([
            'reference' => ['nullable', 'string', 'regex:/^[A-Za-z0-9_-]{1,60}$/D'],
            'student' => ['nullable', 'string', 'max:120', "regex:/^[\p{L}\p{M}\p{N} .()+'’\-]+$/uD"],
        ]);
        $certificates = DB::table('certificates')->when(isset($data['reference']), fn ($query) => $query->where('certificate_number', 'like', strtoupper($data['reference']).'%'))
            ->latest('issued_at')->latest('id')->paginate(20)->withQueryString();
        $students = DB::table('users')->join('role_user', 'role_user.user_id', '=', 'users.id')->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.code', 'student')->where('users.is_active', true)
            ->when(isset($data['student']), function ($query) use ($data): void {
                $term = $data['student'];
                $query->where(function ($students) use ($term): void {
                    $students->where('users.name', 'like', '%'.$term.'%')->orWhere('users.mobile', $this->access->mobile($term));
                    if (ctype_digit($term)) {
                        $students->orWhere('users.id', (int) $term);
                    }
                });
            })->orderBy('users.name')->orderBy('users.id')->limit(150)->get(['users.id', 'users.name']);
        $courses = DB::table('courses')->orderBy('title_en')->get(['id', 'title_bn', 'title_en']);
        $approved = DB::table('applications')->join('users', 'users.id', '=', 'applications.applicant_id')
            ->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id')
            ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')
            ->where('applications.status', 'approved')->where('users.is_active', true)
            ->whereNotExists(function ($records): void {
                $records->from('certificates')->where(fn ($bound) => $bound->whereColumn('certificates.application_id', 'applications.id')
                    ->orWhere(fn ($manual) => $manual->whereColumn('certificates.holder_id', 'applications.applicant_id')
                        ->whereColumn('certificates.course_id', 'courses.id')));
            })->latest('applications.id')->paginate(30, ['applications.id', 'applications.tracking_number', 'users.name', 'courses.title_bn', 'courses.title_en'], 'approved_page')
            ->withQueryString();

        return view('certificates.office', compact('certificates', 'students', 'courses', 'approved'));
    }

    public function store(Request $request, CertificatePdf $pdf): RedirectResponse
    {
        $data = $request->validate([
            'holder_id' => ['required', 'integer', 'min:1'], 'course_id' => ['required', 'integer', 'min:1'],
            'confirm_completion' => ['accepted'], 'pdf_file' => ['nullable', 'file'],
        ]);
        $key = isset($data['pdf_file']) ? $pdf->upload($data['pdf_file']) : null;
        try {
            $record = DB::transaction(function () use ($request, $data, $key) {
                $record = $this->certificates->issue($request->user(), (int) $data['holder_id'], (int) $data['course_id']);
                if ($key) {
                    if ($record->pdf_storage_key || $record->status !== 'issued' || $record->revoked_at) {
                        throw ValidationException::withMessages(['pdf_file' => __('certificates.use_replace')]);
                    }
                    $this->savePdf($request, $record->id, $key);
                }

                return $record;
            }, 5);
        } catch (Throwable $exception) {
            if ($key) {
                Storage::disk('local')->delete($key);
            }

            throw $exception;
        }

        return to_route('office.certificates.index', ['reference' => $record->certificate_number])->with('success', __('certificates.issued'));
    }

    public function auto(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'applications' => ['required', 'array', 'max:100'], 'applications.*' => ['required', 'integer', 'distinct', 'min:1'],
            'confirm_completion' => ['accepted'],
        ]);
        $selected = Application::query()->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id')
            ->whereIn('applications.id', $data['applications'])->where('applications.status', 'approved')
            ->orderBy('applications.applicant_id')->orderBy('applications.id')->get(['applications.id', 'applications.applicant_id', 'admission_offerings.course_id']);
        if ($selected->count() !== count($data['applications'])) {
            throw ValidationException::withMessages(['applications' => __('certificates.ineligible')]);
        }
        DB::transaction(function () use ($request, $selected): void {
            foreach ($selected as $application) {
                $this->certificates->issue($request->user(), $application->applicant_id, $application->course_id, $application->id);
            }
        }, 5);

        return to_route('office.certificates.index')->with('success', __('certificates.issued'));
    }

    public function upload(Request $request, int $certificate, CertificatePdf $pdf): RedirectResponse
    {
        $record = $this->certificates->issued()->find($certificate) ?? abort(404);
        $data = $request->validate(['pdf_file' => ['required', 'file']]);
        $path = $pdf->upload($data['pdf_file']);
        try {
            $old = DB::transaction(function () use ($request, $certificate, $path): ?string {
                $locked = $this->certificates->issued()->lockForUpdate()->find($certificate) ?? abort(404);
                $this->savePdf($request, $certificate, $path);

                return $locked->pdf_storage_key;
            }, 5);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return to_route('office.certificates.index', ['reference' => $record->certificate_number])->with('success', __('certificates.saved'));
    }

    public function showcase(Request $request, int $certificate): RedirectResponse
    {
        $data = $request->validate(['featured' => ['required', 'boolean']]);
        $record = $this->certificates->issued()->find($certificate) ?? abort(404);
        DB::transaction(function () use ($request, $certificate, $data): void {
            $this->certificates->issued()->where('id', $certificate)->update(['showcased' => (bool) $data['featured'], 'updated_at' => now()]);
            $this->access->audit('certificate.showcase_updated', $request->user(), resource: 'certificates', resourceId: $certificate);
        });

        return to_route('office.certificates.index', ['reference' => $record->certificate_number])->with('success', __('certificates.saved'));
    }

    private function savePdf(Request $request, int $certificate, string $path): void
    {
        DB::table('certificates')->where('id', $certificate)->update(['pdf_storage_key' => $path, 'updated_at' => now()]);
        $this->access->audit('certificate.pdf_saved', $request->user(), resource: 'certificates', resourceId: $certificate);
    }
}
