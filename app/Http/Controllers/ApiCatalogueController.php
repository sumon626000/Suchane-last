<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\PortalEntry;
use App\Support\AdmissionCatalogue;
use App\Support\AdmissionWorkflow;
use App\Support\MerchantGateway;
use App\Support\PortalSection;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

class ApiCatalogueController extends Controller
{
    public function courses(AdmissionCatalogue $catalogue): JsonResponse
    {
        $records = DB::table('courses')->where('is_active', true)->orderBy('position')->orderBy('id')
            ->get(['id', 'title_bn', 'title_en', 'level', 'duration_bn', 'duration_en']);
        $offerings = $catalogue->openOfferings()->whereIn('admission_offerings.course_id', $records->pluck('id'))
            ->orderBy('admission_sessions.closes_at')->orderBy('branches.position')->orderBy('admission_offerings.id')
            ->get(['admission_offerings.course_id', 'admission_offerings.capacity', 'admission_offerings.reserved_seats',
                'admission_offerings.fee_minor', 'admission_offerings.stipend_rules', 'admission_sessions.closes_at'])
            ->groupBy('course_id');
        $data = $records->map(function (stdClass $course) use ($offerings): array {
            $options = $offerings->get($course->id, collect());
            $representative = $options->first();
            $stipend = json_decode($representative?->stipend_rules ?? '{}', true) ?: [];

            return [
                'id' => (int) $course->id, 'name_bn' => $course->title_bn, 'name_en' => $course->title_en, 'level' => $course->level,
                'duration_bn' => $course->duration_bn, 'duration_en' => $course->duration_en,
                'seats_total' => (int) $options->sum('capacity'),
                'seats_available' => (int) $options->sum(fn (stdClass $option): int => max(0, $option->capacity - $option->reserved_seats)),
                'fee' => MerchantGateway::amount($representative?->fee_minor ?? 0),
                'stipend_male' => MerchantGateway::amount($stipend['male'] ?? 0),
                'stipend_female' => MerchantGateway::amount($stipend['female'] ?? 0),
                'application_deadline' => $representative ? CarbonImmutable::createFromFormat('!Y-m-d',
                    CarbonImmutable::parse($representative->closes_at, 'UTC')->tz('Asia/Dhaka')->toDateString(), 'UTC')->toISOString() : null,
            ];
        });

        return response()->json(['data' => $data]);
    }

    public function notices(): JsonResponse
    {
        $data = PortalEntry::published()->where('kind', PortalSection::Notices->value)->latest('published_at')->latest('id')
            ->get(['id', 'title_bn', 'title_en', 'body_bn', 'body_en', 'details', 'published_at'])
            ->map(fn (PortalEntry $notice): array => [
                'id' => $notice->id, 'title_bn' => $notice->title_bn, 'title_en' => $notice->title_en,
                'body_bn' => $notice->body_bn, 'body_en' => $notice->body_en,
                'type' => $notice->details['notice_type'] ?? 'general',
                'published_at' => $notice->published_at?->toISOString(),
            ]);

        return response()->json(['data' => $data]);
    }

    public function applications(Request $request): JsonResponse
    {
        $filter = $request->validate(['status' => ['nullable', 'string', 'max:32']]);
        $query = Application::query()->join('admission_offerings', 'admission_offerings.id', '=', 'applications.admission_offering_id')
            ->join('courses', 'courses.id', '=', 'admission_offerings.course_id')->join('users', 'users.id', '=', 'applications.applicant_id')
            ->whereNotNull('applications.submitted_at')->where('applications.status', '!=', 'draft');
        if (filled($filter['status'] ?? null)) {
            $states = match ($filter['status']) {
                'pending' => ['pending', 'submitted'],
                'verified' => ['verified', 'under_review'],
                default => [$filter['status']],
            };
            $query->whereIn('applications.status', $states);
        }
        $data = $query->latest('applications.created_at')->latest('applications.id')->limit(100)->get([
            'applications.id', 'applications.tracking_number', 'applications.created_at', 'applications.status',
            'applications.applicant_id', 'applications.encrypted_form_data', 'users.name as account_name', 'users.mobile as account_mobile',
            'courses.id as course_id', 'courses.title_bn as course_name',
        ])->map(function (Application $application): array {
            $form = $application->encrypted_form_data ?? [];

            return [
                'id' => $application->id, 'application_no' => $application->tracking_number,
                'full_name' => $form['applicant_bn'] ?? $application->account_name,
                'mobile' => $form['mobile'] ?? $application->account_mobile,
                'status' => AdmissionWorkflow::status($application->status),
                'course_id' => (int) $application->course_id, 'user_id' => (int) $application->applicant_id,
                'created_at' => $application->created_at?->toISOString(),
                'course' => ['id' => (int) $application->course_id, 'name_bn' => $application->course_name],
                'user' => ['id' => (int) $application->applicant_id, 'name' => $application->account_name],
            ];
        });

        return response()->json(['data' => $data]);
    }
}
