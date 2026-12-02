<?php

namespace App\Http\Controllers;

use App\Support\AccountAccess;
use App\Support\EbtDrafts;
use App\Support\EbtPolicy;
use App\Support\EbtUploads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Throwable;

class EbtDocumentController extends Controller
{
    public function __construct(private EbtDrafts $drafts, private EbtUploads $uploads, private AccountAccess $access) {}

    public function store(Request $request, int $application, string $kind): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        $draft = $this->drafts->owned($application, $actor);
        $policy = EbtPolicy::forApplication($draft);
        $this->drafts->requireEditable($draft, $actor, $policy);
        $data = $request->validate([
            'identity_type' => ['nullable', Rule::in($policy->identities())],
            'overseas_work' => ['nullable', 'boolean'],
        ]);
        $context = [
            'identity_type' => $data['identity_type'] ?? ($draft->encrypted_form_data['identity_type'] ?? 'nid'),
            'overseas_work' => isset($data['overseas_work'])
                ? (bool) $data['overseas_work'] : ($draft->encrypted_form_data['overseas_work'] ?? false),
        ];
        $slot = $policy->slots()[$kind] ?? null;
        if (! $slot || ! in_array($kind, $policy->requiredKinds($context), true)) {
            throw ValidationException::withMessages(['file' => __('ebt.unavailable_document')]);
        }
        $file = $request->file('file');
        $image = $this->uploads->verify(is_array($file) ? null : $file, $slot['width'], $slot['height']);
        $path = $this->uploads->store($application, $image['bytes']);

        try {
            $id = DB::transaction(function () use ($application, $actor, $kind, $context, $image, $path): int {
                $locked = $this->drafts->owned($application, $actor, lock: true);
                DB::table('admission_sessions')->where('id', $locked->admission_session_id)->lockForUpdate()->first();
                $policy = EbtPolicy::forApplication($locked);
                $this->drafts->requireEditable($locked, $actor, $policy);
                if (! in_array($kind, $policy->requiredKinds($context), true)) {
                    throw ValidationException::withMessages(['file' => __('ebt.unavailable_document')]);
                }
                $all = DB::table('application_documents')->where('application_id', $application)->where('kind', $kind);
                $version = (int) (clone $all)->max('version') + 1;
                (clone $all)->whereNull('superseded_at')->update(['superseded_at' => now(), 'updated_at' => now()]);
                $id = DB::table('application_documents')->insertGetId([
                    'application_id' => $application, 'kind' => $kind, 'version' => $version, 'storage_key' => $path,
                    'media_type' => $image['mime'], 'byte_count' => strlen($image['bytes']), 'width_px' => $image['width'],
                    'height_px' => $image['height'], 'sha256' => hash('sha256', $image['bytes']), 'created_at' => now(), 'updated_at' => now(),
                ]);
                $locked->forceFill(['consented_at' => null])->save();
                $this->access->audit('ebt.document_saved', $actor, resource: 'applications', resourceId: $application);

                return $id;
            }, 3);
        } catch (Throwable $exception) {
            $this->uploads->discard($path);

            throw $exception;
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('ebt.uploaded'), 'url' => route('account.ebt.documents.show', [$application, $id]),
                'image' => str_starts_with($image['mime'], 'image/'), 'kind' => $kind,
            ], 201);
        }

        return to_route('account.ebt.edit', $application)->with('success', __('ebt.uploaded'));
    }

    public function show(Request $request, int $application, int $document): Response
    {
        $this->drafts->owned($application, $request->user());

        return $this->fileResponse($application, $document);
    }

    public function fileResponse(int $application, int $document): Response
    {
        $record = DB::table('application_documents')->where('application_id', $application)->whereNull('superseded_at')->find($document);
        abort_unless($record, 404);
        $extension = match ($record->media_type) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf', default => null,
        };
        abort_unless($extension, 404);
        $bytes = $this->uploads->read($record->storage_key, $record->sha256);
        abort_if($bytes === null, 404);
        $headers = new ResponseHeaderBag;
        $disposition = $headers->makeDisposition(
            $extension === 'pdf' ? ResponseHeaderBag::DISPOSITION_ATTACHMENT : ResponseHeaderBag::DISPOSITION_INLINE,
            'ebt-document.'.$extension,
        );

        return response($bytes, headers: [
            'Content-Type' => $record->media_type, 'Content-Disposition' => $disposition,
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
