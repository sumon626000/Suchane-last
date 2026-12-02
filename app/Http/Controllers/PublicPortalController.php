<?php

namespace App\Http\Controllers;

use App\Models\PortalEntry;
use App\Support\AdmissionCatalogue;
use App\Support\PortalSection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicPortalController extends Controller
{
    public function __construct(private AdmissionCatalogue $catalogue) {}

    public function home(): View
    {
        $notices = $this->published(PortalSection::Notices)->reorder('published_at', 'desc')->orderByDesc('id')->limit(4)->get();
        $management = $this->published(PortalSection::Management)->limit(10)->get();
        $banners = $this->published(PortalSection::Banner)->limit(5)->get()->flatMap->assets->take(5);
        $gallery = $this->published(PortalSection::Gallery)->limit(8)->get();
        $showcase = $this->published(PortalSection::Showcase)->limit(4)->get();
        $introduction = $this->published(PortalSection::About)->whereNotNull('body_bn')->first();
        $courses = DB::table('courses')->where('is_active', true)->orderBy('position')->orderBy('id')
            ->limit(4)->get(['code', 'title_bn', 'title_en']);
        $branches = DB::table('branches')->where('is_active', true)->orderBy('position')->orderBy('id')
            ->limit(4)->get();
        $openOfferings = $this->catalogue->openOfferings()->get(['admission_offerings.capacity', 'admission_offerings.stipend_rules']);
        $overview = [
            'courses' => DB::table('courses')->where('is_active', true)->count(),
            'total_seats' => $openOfferings->sum('capacity'),
            'branches' => DB::table('branches')->where('is_active', true)->count(),
            'max_stipend' => $openOfferings->reduce(static function (int $highest, object $offering): int {
                $stipends = json_decode($offering->stipend_rules ?? '{}', true);

                return max($highest, (int) ($stipends['male'] ?? 0), (int) ($stipends['female'] ?? 0), (int) ($stipends['third_gender'] ?? 0));
            }, 0),
        ];
        $coursePhotos = $this->published(PortalSection::CoursePhoto)->whereIn('slug', $courses->pluck('code'))->get()->keyBy('slug');
        $branchPhotos = $this->published(PortalSection::BranchPhoto)->whereIn('slug', $branches->pluck('code'))->get()->keyBy('slug');
        $batches = $this->catalogue->openOfferings()->join('batches', 'batches.admission_offering_id', '=', 'admission_offerings.id')
            ->where('batches.is_active', true)
            ->orderBy('batches.id')->limit(4)->get([
                'batches.title_bn', 'batches.title_en', 'batches.schedule_bn', 'batches.schedule_en', 'courses.code as course_code',
            ]);

        return view('landing', compact(
            'notices', 'management', 'banners', 'gallery', 'showcase', 'batches', 'introduction',
            'courses', 'branches', 'coursePhotos', 'branchPhotos', 'overview',
        ));
    }

    public function section(PortalSection $section): View
    {
        $query = $this->published($section);
        if ($section === PortalSection::Notices) {
            $query->reorder('published_at', 'desc')->orderByDesc('id');
        }

        $entries = $query->paginate(16)->withQueryString();
        $supportEmail = 'help@suchana.bd';
        $branches = collect();
        $branchPhotos = collect();
        $showcased = collect();
        $management = $section === PortalSection::About ? $this->published(PortalSection::Management)->limit(10)->get() : collect();
        if ($section === PortalSection::Contact) {
            $value = DB::table('portal_settings')->where('key', 'support_email')->value('value');
            $supportEmail = $value !== null ? json_decode($value, true) : $supportEmail;
            $branches = DB::table('branches')->where('is_active', true)->orderBy('position')->orderBy('id')->limit(6)->get();
            $branchPhotos = $this->published(PortalSection::BranchPhoto)->whereIn('slug', $branches->pluck('code'))->get()->keyBy('slug');
        }
        if ($section === PortalSection::Showcase) {
            $showcased = DB::table('certificates')->where('showcased', true)->where('status', 'issued')->whereNull('revoked_at')
                ->latest('issued_at')->limit(20)->get(['certificate_number', 'verification_code', 'certificate_snapshot']);
        }

        return view('portal.section', compact('section', 'entries', 'supportEmail', 'branches', 'branchPhotos', 'showcased', 'management'));
    }

    public function entry(PortalSection $section, string $slug): View
    {
        $entry = $this->published($section)->where('slug', $slug)->firstOrFail();

        return view('portal.entry', compact('entry'));
    }

    public function demoDownload(string $slug): StreamedResponse
    {
        abort_unless(app()->environment('local'), 404);
        $entry = $this->published(PortalSection::Downloads)->where('slug', $slug)->firstOrFail();

        return response()->streamDownload(static function () use ($entry): void {
            echo "\xEF\xBB\xBF".$entry->title_bn."\n".$entry->body_bn."\n\n".$entry->title_en."\n".$entry->body_en."\n";
        }, 'suchana-'.substr($slug, strlen('demo-')).'.txt', ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function courses(): View
    {
        $courses = DB::table('courses')->where('is_active', true)->orderBy('position')->orderBy('id')->paginate(12);
        $photos = $this->published(PortalSection::CoursePhoto)->whereIn('slug', $courses->pluck('code'))->get()->keyBy('slug');

        return view('portal.courses', compact('courses', 'photos'));
    }

    public function course(string $code): View
    {
        $course = DB::table('courses')->where('is_active', true)->where('code', $code)->first();
        abort_if($course === null, 404);
        $photo = $this->published(PortalSection::CoursePhoto)->where('slug', $code)->first()?->assets->first();

        $offerings = $this->catalogue->openOfferings()->where('admission_offerings.course_id', $course->id)
            ->orderBy('admission_sessions.closes_at')
            ->select([
                'admission_offerings.*', 'branches.name_bn', 'branches.name_en', 'admission_sessions.closes_at', 'admission_sessions.age_reference_date',
                'admission_sessions.title_bn as session_bn', 'admission_sessions.title_en as session_en',
            ])
            ->selectSub(DB::table('admission_form_versions')->select('id')
                ->whereColumn('admission_session_id', 'admission_sessions.id')->where('published_at', '<=', now())->orderByDesc('version')->limit(1), 'published_form_id')
            ->get();
        $formRules = DB::table('admission_form_versions')->whereIn('id', $offerings->pluck('published_form_id')->filter())
            ->pluck('field_rules', 'id')->map(fn (?string $rules): array => json_decode($rules ?? '{}', true) ?? []);
        $batches = DB::table('batches')->whereIn('admission_offering_id', $offerings->pluck('id'))->where('is_active', true)
            ->select('batches.*')->selectSub($this->catalogue->occupiedBatchSeats()->whereColumn('batch_id', 'batches.id')->selectRaw('COUNT(*)'), 'occupied')
            ->orderBy('id')->get()->groupBy('admission_offering_id');

        return view('portal.course', compact('course', 'offerings', 'photo', 'batches', 'formRules'));
    }

    public function branches(): View
    {
        $branches = DB::table('branches')->leftJoin('upazilas', 'upazilas.id', '=', 'branches.upazila_id')
            ->leftJoin('districts', 'districts.id', '=', 'upazilas.district_id')
            ->where('branches.is_active', true)->orderBy('branches.position')->orderBy('branches.id')->paginate(12, [
                'branches.*', 'upazilas.name_bn as upazila_bn', 'upazilas.name_en as upazila_en',
                'districts.name_bn as district_bn', 'districts.name_en as district_en',
            ]);
        $photos = $this->published(PortalSection::BranchPhoto)->whereIn('slug', $branches->pluck('code'))->get()->keyBy('slug');

        return view('portal.branches', compact('branches', 'photos'));
    }

    public function sitemap(): Response
    {
        $urls = [
            route('home'), route('courses.index'), route('branches.index'),
            ...array_map(fn ($section): string => route('portal.section', $section), PortalSection::publicPaths()),
        ];

        foreach (PortalEntry::published()->whereIn('kind', PortalSection::publicPaths())->select('kind', 'slug')->cursor() as $entry) {
            $urls[] = route('portal.entry', [$entry->kind, $entry->slug]);
        }

        foreach (DB::table('courses')->where('is_active', true)->select('code')->cursor() as $course) {
            $urls[] = route('courses.show', $course->code);
        }

        return response()->view('portal.sitemap', compact('urls'))->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /** @return Builder<PortalEntry> */
    private function published(PortalSection $section): Builder
    {
        return PortalEntry::published()->where('kind', $section->value)->with('assets')->orderBy('position')->orderBy('id');
    }
}
