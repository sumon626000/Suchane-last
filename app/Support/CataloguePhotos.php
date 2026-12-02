<?php

namespace App\Support;

use App\Models\PortalAsset;
use App\Models\PortalEntry;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;

class CataloguePhotos
{
    public function entry(DirectorySection $section, string $code, bool $lock = false): ?PortalEntry
    {
        $entry = PortalEntry::query()->where('kind', $section->photoSection()?->value)->where('slug', $code);

        return ($lock ? $entry->lockForUpdate() : $entry)->first();
    }

    public function store(?UploadedFile $file): ?string
    {
        if ($file === null) {
            return null;
        }

        try {
            $path = $file->store('catalogue', 'portal_media');
        } catch (FilesystemException) {
            throw ValidationException::withMessages(['photo' => __('accounts.photo_failed')]);
        }
        if (! is_string($path)) {
            throw ValidationException::withMessages(['photo' => __('accounts.photo_failed')]);
        }

        return $path;
    }

    /** @return array{string, string} */
    public function copyPublished(string $url): array
    {
        $parts = parse_url($url);
        $origin = parse_url(config('app.url'));
        if (! is_array($parts) || isset($parts['query']) || isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])
            || (isset($parts['host']) && (
                ($parts['scheme'] ?? null) !== ($origin['scheme'] ?? null)
                || $parts['host'] !== ($origin['host'] ?? null) || ($parts['port'] ?? null) !== ($origin['port'] ?? null)
            )) || (! isset($parts['host']) && isset($parts['scheme']))
            || ! preg_match('~^/portal-media/([1-9][0-9]{0,17})$~D', $parts['path'] ?? '', $match)) {
            throw ValidationException::withMessages(['photo_url' => __('catalogue.photo_url_invalid')]);
        }

        $asset = PortalAsset::query()->with('entry')->find((int) $match[1]);
        $parentTable = match ($asset?->entry->kind) {
            PortalSection::BranchPhoto => 'branches',
            PortalSection::CoursePhoto => 'courses',
            default => null,
        };
        $disk = Storage::disk('portal_media');
        if (! $asset || ! $asset->isImage() || ! $asset->entry->isPublished()
            || ($parentTable && ! DB::table($parentTable)->where('code', $asset->entry->slug)->where('is_active', true)->exists())
            || ! $disk->exists($asset->storage_key)) {
            throw ValidationException::withMessages(['photo_url' => __('catalogue.photo_url_invalid')]);
        }

        $extension = match ($asset->media_type) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'
        };
        $path = 'catalogue/'.Str::uuid().'.'.$extension;
        try {
            if ($disk->size($asset->storage_key) > 2048 * 1024 || ! $disk->copy($asset->storage_key, $path)) {
                throw ValidationException::withMessages(['photo_url' => __('catalogue.photo_url_invalid')]);
            }
        } catch (FilesystemException) {
            throw ValidationException::withMessages(['photo_url' => __('catalogue.photo_url_invalid')]);
        }

        return [$path, $asset->media_type];
    }

    /** @param array<string,mixed> $record @return list<string> */
    public function update(DirectorySection $section, array $record, string $previousCode, ?string $path, ?string $mime, bool $remove): array
    {
        $entry = $this->entry($section, $previousCode, lock: true);
        if (! $entry && $path === null) {
            return [];
        }

        if ($entry && $record['code'] !== $previousCode && $this->entry($section, $record['code'])) {
            throw ValidationException::withMessages(['code' => __('catalogue.photo_code_conflict')]);
        }

        $title = $section->nameField();
        $entry ??= new PortalEntry;
        $entry->fill([
            'kind' => $section->photoSection(), 'slug' => $record['code'],
            'title_bn' => $record[$title.'_bn'], 'title_en' => $record[$title.'_en'],
            'published_at' => $record['is_active'] && ! $remove ? ($entry->published_at ?? now()) : $entry->published_at,
            'archived_at' => $record['is_active'] && ! $remove ? null : now(),
        ])->save();

        if (! $remove && $path === null) {
            return [];
        }

        $discarded = $entry->assets()->pluck('storage_key')->all();
        $entry->assets()->delete();
        if ($path !== null) {
            $entry->assets()->create([
                'storage_key' => $path, 'media_type' => $mime,
                'alt_bn' => mb_substr($record[$title.'_bn'], 0, 180), 'alt_en' => mb_substr($record[$title.'_en'], 0, 180),
            ]);
        }

        return $discarded;
    }

    /** @param list<string> $paths */
    public function discard(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk('portal_media')->delete($paths);
        }
    }
}
