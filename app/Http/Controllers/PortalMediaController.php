<?php

namespace App\Http\Controllers;

use App\Models\PortalAsset;
use App\Support\AccountAccess;
use App\Support\AdmissionCatalogue;
use App\Support\PortalSection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalMediaController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request, PortalAsset $asset, AccountAccess $access, AdmissionCatalogue $catalogue): StreamedResponse
    {
        $published = $asset->entry->isPublished();
        $parentTable = match ($asset->entry->kind) {
            PortalSection::BranchPhoto => 'branches',
            PortalSection::CoursePhoto => 'courses',
            default => null,
        };
        $parent = $parentTable ? DB::table($parentTable)->where('code', $asset->entry->slug)->first(['id', 'is_active']) : null;
        $published = $published && ($parentTable === null || $parent?->is_active);
        if (! $published) {
            $editor = $access->officeSession($request);
            abort_unless($editor && (Gate::forUser($editor)->allows('manage-portal-content')
                || ($parentTable !== null && $catalogue->global($editor))
                || ($parentTable === 'branches' && $parent && $access->permits($editor, 'catalogue.branch', $parent->id))), 404);
        }

        $disk = Storage::disk('portal_media');
        abort_unless($disk->exists($asset->storage_key), 404);

        $headers = [
            'Content-Type' => $asset->media_type,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ];

        return $asset->isImage()
            ? $disk->response($asset->storage_key, null, $headers)
            : $disk->download($asset->storage_key, $asset->entry->slug.'-'.$asset->id.'.pdf', $headers);
    }
}
