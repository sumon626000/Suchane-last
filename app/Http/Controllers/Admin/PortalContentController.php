<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalAsset;
use App\Models\PortalEntry;
use App\Support\PortalSection;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class PortalContentController extends Controller
{
    public function index(Request $request): View
    {
        $section = PortalSection::tryFrom($request->string('section')->toString());
        $entries = PortalEntry::query()->when($section, fn ($query) => $query->where('kind', $section->value))
            ->latest('updated_at')->paginate(20)->withQueryString();

        return view('portal-admin.contents', compact('entries', 'section'));
    }

    public function create(): View
    {
        return view('portal-admin.edit-content', ['entry' => new PortalEntry, 'maxUploadKb' => $this->maxUploadKb()]);
    }

    public function edit(PortalEntry $entry): View
    {
        return view('portal-admin.edit-content', ['entry' => $entry->load('assets'), 'maxUploadKb' => $this->maxUploadKb()]);
    }

    public function preview(PortalEntry $entry): Response
    {
        return response()->view('portal.entry', ['entry' => $entry->load('assets'), 'preview' => true])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new PortalEntry);
    }

    public function update(Request $request, PortalEntry $entry): RedirectResponse
    {
        return $this->save($request, $entry);
    }

    public function archive(PortalEntry $entry): RedirectResponse
    {
        $entry->update(['archived_at' => now()]);

        return to_route('portal-admin.contents.index')->with('success', __('portal.saved'));
    }

    public function updateAsset(Request $request, PortalEntry $entry, PortalAsset $asset): RedirectResponse
    {
        abort_unless($asset->portal_entry_id === $entry->id, 404);
        $required = $asset->isImage() ? 'required' : 'nullable';
        $asset->update($request->validate([
            'caption_bn' => ['nullable', 'required_with:caption_en', 'string', 'max:180'],
            'caption_en' => ['nullable', 'required_with:caption_bn', 'string', 'max:180'],
            'alt_bn' => [$required, 'string', 'max:180'],
            'alt_en' => [$required, 'string', 'max:180'],
            'position' => ['required', 'integer', 'between:0,9999'],
        ]));

        return to_route('portal-admin.contents.edit', $entry)->with('success', __('portal.saved'));
    }

    public function removeAsset(PortalEntry $entry, PortalAsset $asset): RedirectResponse
    {
        abort_unless($asset->portal_entry_id === $entry->id, 404);
        DB::transaction(function () use ($entry, $asset): void {
            $record = PortalEntry::lockForUpdate()->findOrFail($entry->id);
            if ($record->kind === PortalSection::Research && $record->published_at && ! $record->archived_at
                && blank($record->destination_url) && $asset->media_type === 'application/pdf'
                && ! $record->assets()->whereKeyNot($asset->id)->where('media_type', 'application/pdf')->exists()) {
                throw ValidationException::withMessages(['files' => __('portal.research_attachment_required')]);
            }
            $asset->delete();
        });
        Storage::disk('portal_media')->delete($asset->storage_key);

        return to_route('portal-admin.contents.edit', $entry)->with('success', __('portal.saved'));
    }

    private function save(Request $request, PortalEntry $entry): RedirectResponse
    {
        $requestedKind = $request->input('kind');
        $section = $entry->kind ?? (is_string($requestedKind) ? PortalSection::tryFrom($requestedKind) : null);
        $allowedMedia = $section?->imageOnly() ? 'mimetypes:image/jpeg,image/png,image/webp' : 'mimetypes:image/jpeg,image/png,image/webp,application/pdf';
        $detailRules = [];
        $charterPublication = $section === PortalSection::Charter && $request->input('publication') === 'publish';
        foreach ($section?->bilingualDetails() ?? [] as $key) {
            $required = $charterPublication ? 'required' : 'nullable';
            $max = $section === PortalSection::Management ? 'max:160' : 'max:500';
            $detailRules['details.'.$key.'_bn'] = [$required, 'required_with:details.'.$key.'_en', 'string', $max];
            $detailRules['details.'.$key.'_en'] = [$required, 'required_with:details.'.$key.'_bn', 'string', $max];
        }
        if ($section === PortalSection::Research) {
            $detailRules['details.research_date'] = ['required_if:publication,publish', 'nullable', 'date_format:Y-m-d'];
        }
        if ($section === PortalSection::Notices) {
            $detailRules['details.notice_type'] = ['nullable', 'string', 'max:40'];
        }
        if ($section === PortalSection::HomeFeature) {
            $detailRules['details.links'] = ['nullable', 'array', 'list', 'max:4'];
            $detailRules['details.links.*'] = ['array:label_bn,label_en,url'];
            $detailRules['details.links.*.label_bn'] = ['nullable', 'required_with:details.links.*.label_en,details.links.*.url', 'string', 'max:180'];
            $detailRules['details.links.*.label_en'] = ['nullable', 'required_with:details.links.*.label_bn,details.links.*.url', 'string', 'max:180'];
            $detailRules['details.links.*.url'] = ['nullable', 'string', 'max:2048', Rule::anyOf([
                ['url:http,https'],
                ['regex:~\A/(?!/)[a-zA-Z0-9/_-]*(?:#[a-zA-Z0-9_-]+)?\z~'],
            ])];
        }
        $data = $request->validate([
            'kind' => ['required', $entry->exists ? Rule::in([$entry->kind->value]) : Rule::enum(PortalSection::class)],
            'slug' => [
                'required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('portal_entries')->where('kind', $section?->value)->ignore($entry),
            ],
            'title_bn' => ['required', 'string', 'max:200'],
            'title_en' => ['required', 'string', 'max:200'],
            'body_bn' => ['nullable', 'string', 'required_with:body_en', 'max:16000', ...($charterPublication || $section === PortalSection::Research ? ['required_if:publication,publish'] : [])],
            'body_en' => ['nullable', 'string', 'required_with:body_bn', 'max:16000', ...($charterPublication || $section === PortalSection::Research ? ['required_if:publication,publish'] : [])],
            'destination_url' => ['nullable', 'url:http,https', 'max:2048', ...($section === PortalSection::Partners ? ['required_if:publication,publish'] : [])],
            'position' => ['required', 'integer', 'between:0,9999'],
            'publication' => ['required', Rule::in(['draft', 'publish'])],
            'publish_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'details' => ['nullable', 'array'],
            ...$detailRules,
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['required', 'file', $allowedMedia, 'max:'.$this->maxUploadKb()],
        ]);

        $files = $data['files'] ?? [];
        $publishedAt = $data['publication'] === 'publish'
            ? (filled($data['publish_at'] ?? null)
                ? CarbonImmutable::createFromFormat('Y-m-d\TH:i', $data['publish_at'], 'Asia/Dhaka')->utc()
                : now())
            : null;

        if ($section === PortalSection::Management && $publishedAt && blank($data['details']['role_bn'] ?? null)) {
            throw ValidationException::withMessages(['details.role_bn' => __('portal.management_role_required')]);
        }

        unset($data['files'], $data['publication'], $data['publish_at']);
        $detailKeys = array_map(fn (string $key): string => substr($key, 8), array_keys($detailRules));
        $data['details'] = Arr::only($data['details'] ?? [], $detailKeys) ?: null;
        if ($section === PortalSection::HomeFeature) {
            $data['details'] = ['links' => array_values(array_filter(
                $data['details']['links'] ?? [],
                fn (array $link): bool => filled($link['label_bn'] ?? null),
            ))];
        }
        $stored = [];
        $replaced = [];

        try {
            DB::transaction(function () use ($entry, $data, $files, $publishedAt, $section, &$stored, &$replaced): void {
                $record = $entry->exists ? PortalEntry::lockForUpdate()->findOrFail($entry->id) : $entry;
                $assetCount = $record->exists ? $record->assets()->count() : 0;
                $limit = in_array($section, [PortalSection::Branding, PortalSection::HomeFeature, PortalSection::HomepageLogo, PortalSection::CoursePhoto, PortalSection::BranchPhoto], true) ? 1 : 5;

                if ($publishedAt && $section === PortalSection::Research && blank($data['destination_url'] ?? null)
                    && ! $record->assets()->where('media_type', 'application/pdf')->exists()
                    && ! collect($files)->contains(fn ($file): bool => $file->getMimeType() === 'application/pdf')) {
                    throw ValidationException::withMessages(['files' => __('portal.research_attachment_required')]);
                }

                if ($limit === 1 && count($files) === 1 && $assetCount > 0) {
                    $replaced = $record->assets()->pluck('storage_key')->all();
                    $record->assets()->delete();
                    $assetCount = 0;
                }

                if ($assetCount + count($files) > $limit) {
                    throw ValidationException::withMessages(['files' => __('portal.asset_limit', ['limit' => $limit])]);
                }

                $record->fill($data + ['published_at' => $publishedAt, 'archived_at' => null])->save();

                foreach ($files as $file) {
                    $path = $file->store('items', 'portal_media');
                    if (! is_string($path)) {
                        throw new RuntimeException('Portal upload could not be stored.');
                    }
                    $stored[] = $path;
                    $record->assets()->create([
                        'storage_key' => $path,
                        'media_type' => $file->getMimeType(),
                        'alt_bn' => mb_substr($record->title_bn, 0, 180),
                        'alt_en' => mb_substr($record->title_en, 0, 180),
                        'position' => ++$assetCount,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('portal_media')->delete($stored);

            throw $exception;
        }

        Storage::disk('portal_media')->delete($replaced);

        return to_route('portal-admin.contents.edit', $entry)->with('success', __('portal.saved'));
    }

    private function maxUploadKb(): int
    {
        return min(8192, (int) floor(UploadedFile::getMaxFilesize() / 1024));
    }
}
