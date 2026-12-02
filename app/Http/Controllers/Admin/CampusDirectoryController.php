<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AccountAccess;
use App\Support\AdmissionCatalogue;
use App\Support\CataloguePhotos;
use App\Support\DirectorySection;
use App\Support\LocalizedValues;
use Illuminate\Database\ForeignKeyConstraintViolationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use stdClass;
use Throwable;

class CampusDirectoryController extends Controller
{
    public function __construct(private AdmissionCatalogue $catalogue, private CataloguePhotos $photos, private AccountAccess $access) {}

    public function index(Request $request, DirectorySection $directory): View
    {
        $scope = $this->scope($request, $directory);
        $records = DB::table($directory->value)->when($scope !== null, fn ($query) => $query->whereIn('id', $scope))
            ->orderBy('position')->orderBy('id')->paginate(20);
        $canCreate = $scope === null;

        return view('catalogue-admin.directory-index', compact('directory', 'records', 'canCreate'));
    }

    public function create(Request $request, DirectorySection $directory): View
    {
        abort_unless($this->catalogue->global($request->user()), 403);

        return $this->form($directory, null);
    }

    public function edit(Request $request, DirectorySection $directory, int $record): View
    {
        $this->scope($request, $directory, $record);

        return $this->form($directory, $this->record($directory, $record));
    }

    public function store(Request $request, DirectorySection $directory): RedirectResponse
    {
        abort_unless($this->catalogue->global($request->user()), 403);

        return $this->save($request, $directory, null);
    }

    public function update(Request $request, DirectorySection $directory, int $record): RedirectResponse
    {
        $this->scope($request, $directory, $record);

        return $this->save($request, $directory, $this->record($directory, $record));
    }

    public function remove(Request $request, DirectorySection $directory, int $record): RedirectResponse
    {
        abort_unless($directory->photoSection() === null && $this->catalogue->global($request->user()), 403);
        try {
            DB::transaction(function () use ($request, $directory, $record): void {
                abort_unless(DB::table($directory->value)->where('id', $record)->lockForUpdate()->first(), 404);
                $inUse = $directory === DirectorySection::Districts
                    ? DB::table('upazilas')->where('district_id', $record)->exists()
                    : DB::table('branches')->where('upazila_id', $record)->exists();
                if ($inUse) {
                    throw ValidationException::withMessages(['code' => __('catalogue.location_in_use')]);
                }
                DB::table($directory->value)->where('id', $record)->delete();
                $this->access->audit('catalogue.directory_removed', $request->user(), resource: $directory->value, resourceId: $record);
            });
        } catch (ForeignKeyConstraintViolationException) {
            throw ValidationException::withMessages(['code' => __('catalogue.location_in_use')]);
        }

        return to_route('catalogue.directory.index', $directory)->with('success', __('portal.saved'));
    }

    /** @return list<int>|null */
    private function scope(Request $request, DirectorySection $directory, ?int $id = null): ?array
    {
        $scope = $this->catalogue->branchScope($request->user());
        abort_unless($scope === null || ($directory === DirectorySection::Branches && $scope !== []), 403);
        abort_if($scope !== null && $id !== null && ! in_array($id, $scope, true), 404);

        return $scope;
    }

    private function record(DirectorySection $directory, int $id): stdClass
    {
        $record = DB::table($directory->value)->where('id', $id)->first();
        abort_unless($record, 404);

        return $record;
    }

    private function form(DirectorySection $directory, ?stdClass $record): View
    {
        $districts = in_array($directory, [DirectorySection::Branches, DirectorySection::Upazilas], true)
            ? DB::table('districts')->orderBy('position')->orderBy('id')->get() : collect();
        $upazilas = $directory === DirectorySection::Branches ? DB::table('upazilas')->orderBy('position')->orderBy('id')->get() : collect();
        $districtId = $directory === DirectorySection::Branches
            ? $upazilas->firstWhere('id', $record?->upazila_id ?? null)?->district_id : ($record->district_id ?? null);
        $photo = $record && $directory->photoSection() ? $this->photos->entry($directory, $record->code)?->assets()->first() : null;

        return view('catalogue-admin.directory-form', compact('directory', 'record', 'districts', 'upazilas', 'districtId', 'photo'));
    }

    private function save(Request $request, DirectorySection $directory, ?stdClass $record): RedirectResponse
    {
        $title = $directory->nameField();
        if (is_string($request->input('code'))) {
            $request->merge(['code' => strtolower(trim($request->input('code')))]);
        }
        $unique = Rule::unique($directory->value, 'code')->ignore($record?->id);
        if ($directory === DirectorySection::Upazilas) {
            $unique->where('district_id', $request->integer('district_id'));
        }
        $needsLocation = $directory === DirectorySection::Branches && $request->boolean('is_active')
            && (($record->upazila_id ?? null) !== null || ! ($record->is_active ?? false));
        $photoRules = $directory->photoSection() ? [
            'is_active' => ['required', 'boolean'],
            'photo' => ['nullable', Rule::prohibitedIf($request->boolean('remove_photo')), 'image', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048', 'dimensions:max_width=4500,max_height=4500'],
            'photo_url' => ['nullable', Rule::prohibitedIf($request->boolean('remove_photo') || $request->hasFile('photo')), 'string', 'max:2048'],
            'remove_photo' => ['nullable', 'boolean'],
        ] : [];
        $geography = match ($directory) {
            DirectorySection::Branches => [
                'district_id' => ['required_with:upazila_id', Rule::requiredIf($needsLocation), 'nullable', 'integer', Rule::exists('districts', 'id')],
                'upazila_id' => ['required_with:district_id', Rule::requiredIf($needsLocation), 'nullable', 'integer',
                    Rule::exists('upazilas', 'id')->where('district_id', $request->integer('district_id'))],
                'address_bn' => ['nullable', 'required_with:address_en', 'string', 'max:2000'],
                'address_en' => ['nullable', 'required_with:address_bn', 'string', 'max:2000'],
                'phone' => ['nullable', 'string', 'regex:/^[+0-9০-৯() .-]{5,32}$/u'],
                'email' => ['nullable', 'email', 'max:254'],
                'map_url' => ['nullable', 'url:http,https', 'max:2048'],
            ],
            DirectorySection::Upazilas => ['district_id' => ['required', 'integer', Rule::exists('districts', 'id')]],
            default => [],
        };
        $course = $directory === DirectorySection::Courses ? [
            'level' => ['nullable', 'string', 'max:80'],
            'duration_bn' => ['nullable', 'required_with:duration_en', 'string', 'max:100'],
            'duration_en' => ['nullable', 'required_with:duration_bn', 'string', 'max:100'],
            'summary_bn' => ['nullable', 'required_with:summary_en', 'string', 'max:8000'],
            'summary_en' => ['nullable', 'required_with:summary_bn', 'string', 'max:8000'],
            'eligibility_bn' => ['nullable', 'required_with:eligibility_en', 'string', 'max:3000'],
            'eligibility_en' => ['nullable', 'required_with:eligibility_bn', 'string', 'max:3000'],
        ] : [];
        $data = $request->validate([
            'code' => ['bail', 'required', 'string', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',
                'max:'.($directory->photoSection() ? 32 : 24), $unique],
            $title.'_bn' => ['required', 'string', 'max:'.match ($directory) {
                DirectorySection::Courses => 200, DirectorySection::Branches => 160, default => 120
            }],
            $title.'_en' => ['required', 'string', 'max:'.match ($directory) {
                DirectorySection::Courses => 200, DirectorySection::Branches => 160, default => 120
            }],
            'position' => ['required', 'integer', 'between:0,9999'],
            ...$photoRules, ...$geography, ...$course,
        ]);

        /** @var UploadedFile|null $upload */
        $upload = $data['photo'] ?? null;
        $path = $this->photos->store($upload);
        $mediaType = $upload?->getMimeType();
        if (isset($data['photo_url'])) {
            [$path, $mediaType] = $this->photos->copyPublished($data['photo_url']);
        }
        $remove = $request->boolean('remove_photo');
        $columns = Arr::except($data, ['photo', 'photo_url', 'remove_photo']);
        if ($directory === DirectorySection::Branches) {
            if (isset($columns['phone'])) {
                $columns['phone'] = LocalizedValues::normalizeDigits($columns['phone']);
            }
            unset($columns['district_id']);
        }

        try {
            [$id, $discarded] = DB::transaction(function () use ($request, $directory, $record, $columns, $path, $mediaType, $remove, $data): array {
                $table = DB::table($directory->value);
                $locked = $record ? (clone $table)->where('id', $record->id)->lockForUpdate()->first() : null;
                abort_if($record && ! $locked, 404);
                if ($directory === DirectorySection::Branches && filled($columns['upazila_id'] ?? null)
                    && ! DB::table('upazilas')->where('id', $columns['upazila_id'])->where('district_id', $data['district_id'])->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['upazila_id' => __('catalogue.location_mismatch')]);
                }
                if ($directory === DirectorySection::Upazilas && $locked && (int) $columns['district_id'] !== $locked->district_id
                    && DB::table('branches')->where('upazila_id', $locked->id)->exists()) {
                    throw ValidationException::withMessages(['district_id' => __('catalogue.location_in_use')]);
                }

                $values = $columns + ['updated_at' => now()];
                if ($locked) {
                    $table->where('id', $locked->id)->update($values);
                    $id = $locked->id;
                } else {
                    $id = $table->insertGetId($values + ['created_at' => now()]);
                }
                $discarded = $directory->photoSection()
                    ? $this->photos->update($directory, $columns, $locked->code ?? $columns['code'], $path, $mediaType, $remove)
                    : [];
                $this->access->audit('catalogue.directory_saved', $request->user(), resource: $directory->value, resourceId: $id);

                return [$id, $discarded];
            }, 3);
        } catch (Throwable $exception) {
            $this->photos->discard($path ? [$path] : []);
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['code' => __('catalogue.duplicate_code')]);
            }

            throw $exception;
        }
        $this->photos->discard($discarded);

        return to_route('catalogue.directory.edit', [$directory, $id])->with('success', __('portal.saved'));
    }
}
