<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PortalEntry;
use App\Support\AccountAccess;
use App\Support\CommunicationOutbox;
use App\Support\PortalSection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CommunicationsController extends Controller
{
    public function __construct(private AccountAccess $access, private CommunicationOutbox $mail) {}

    public function inbox(Request $request): View
    {
        $input = $request->validate(['status' => ['nullable', 'in:open,resolved,archived'], 'request' => ['nullable', 'integer', 'min:1']]);
        $items = DB::table('support_requests')->when(isset($input['status']), fn ($query) => $query->where('status', $input['status']))
            ->latest('id')->paginate(20, ['id', 'reference', 'status', 'created_at'])->withQueryString();
        $focused = isset($input['request']) ? DB::table('support_requests')->find($input['request']) : null;
        $message = $focused ? json_decode(Crypt::decryptString($focused->encrypted_message), true, flags: JSON_THROW_ON_ERROR) : null;

        return view('communications.inbox', compact('items', 'focused', 'message'));
    }

    public function supportStatus(Request $request, int $ticket): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:open,resolved,archived']]);
        DB::transaction(function () use ($request, $ticket, $data): void {
            $row = DB::table('support_requests')->lockForUpdate()->find($ticket) ?? abort(404);
            if ($row->status !== $data['status']) {
                $message = json_decode(Crypt::decryptString($row->encrypted_message), true, flags: JSON_THROW_ON_ERROR);
                $message['history'][] = [
                    'from' => $row->status, 'to' => $data['status'],
                    'actor' => $request->user()->name, 'at' => now()->toIso8601String(),
                ];
                DB::table('support_requests')->where('id', $ticket)->update([
                    'status' => $data['status'], 'updated_at' => now(),
                    'encrypted_message' => Crypt::encryptString(json_encode($message, JSON_THROW_ON_ERROR)),
                ]);
                $this->access->audit('support.status_changed', $request->user(), resource: 'support_requests', resourceId: $ticket);
            }
        });

        return to_route('office.communications.inbox', ['request' => $ticket])->with('success', __('portal.saved'));
    }

    public function archive(Request $request, int $ticket): RedirectResponse
    {
        $request->merge(['status' => 'archived']);

        return $this->supportStatus($request, $ticket);
    }

    public function index(Request $request): View
    {
        $input = $request->validate([
            'event' => ['nullable', Rule::in(CommunicationOutbox::Events)],
            'status' => ['nullable', Rule::in(CommunicationOutbox::States)],
        ]);
        $locale = $request->query('locale') === 'en' ? 'en' : 'bn';
        $event = $input['event'] ?? 'registered';
        $template = DB::table('notification_templates')->where(['event_code' => $event, 'channel' => 'mail', 'locale' => $locale])->first();
        $deliveries = DB::table('notification_deliveries')->when(isset($input['event']), fn ($query) => $query->where('event_code', $input['event']))
            ->when(isset($input['status']), fn ($query) => $query->where('status', $input['status']))
            ->latest('id')->paginate(25, ['id', 'event_code', 'locale', 'status', 'attempts', 'failure_code', 'sent_at', 'created_at'])->withQueryString();
        $notices = PortalEntry::published()->where('kind', PortalSection::Notices->value)->latest('published_at')
            ->limit(50)->get(['id', 'title_bn', 'title_en']);
        $broadcasts = DB::table('notice_broadcasts')->whereIn('portal_entry_id', $notices->pluck('id'))->pluck('status', 'portal_entry_id');

        return view('communications.office', compact('template', 'event', 'locale', 'deliveries', 'notices', 'broadcasts'));
    }

    public function template(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'event' => ['required', Rule::in(CommunicationOutbox::Events)],
            'locale' => ['required', 'in:bn,en'], 'subject' => ['required', 'string', 'max:220', 'not_regex:/[\r\n]/'],
            'message' => ['required', 'string', 'max:8000'], 'is_active' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $data): void {
            DB::table('notification_templates')->upsert([[
                'event_code' => $data['event'], 'channel' => 'mail', 'locale' => $data['locale'],
                'subject' => $data['subject'], 'message' => $data['message'], 'is_active' => (bool) $data['is_active'],
                'created_at' => now(), 'updated_at' => now(),
            ]], ['event_code', 'channel', 'locale'], ['subject', 'message', 'is_active', 'updated_at']);
            $this->access->audit('communications.template_saved', $request->user(), resource: 'notification_templates');
        });

        return to_route('office.communications.index', ['event' => $data['event'], 'locale' => $data['locale']])->with('success', __('portal.saved'));
    }

    public function broadcast(Request $request, int $notice): RedirectResponse
    {
        $request->validate(['confirmed' => ['accepted']]);
        DB::transaction(function () use ($request, $notice): void {
            $entry = PortalEntry::published()->where('kind', PortalSection::Notices->value)->lockForUpdate()->findOrFail($notice);
            $created = DB::table('notice_broadcasts')->insertOrIgnore([
                'portal_entry_id' => $entry->id, 'requested_by' => $request->user()->id, 'maximum_user_id' => DB::table('users')->max('id') ?? 0,
                'status' => 'queued', 'created_at' => now(), 'updated_at' => now(),
            ]);
            if ($created) {
                $this->access->audit('communications.notice_queued', $request->user(), resource: 'portal_entries', resourceId: $notice);
            }
        }, 5);

        return to_route('office.communications.index')->with('success', __('communications.notice_queued'));
    }

    public function retry(Request $request, int $delivery): RedirectResponse
    {
        $data = $request->validate(['confirmed' => ['nullable', 'boolean']]);
        if (! $this->mail->retry($delivery, (bool) ($data['confirmed'] ?? false))) {
            throw ValidationException::withMessages(['delivery' => __('communications.retry_unavailable')]);
        }
        $this->access->audit('communications.retry_queued', $request->user(), resource: 'notification_deliveries', resourceId: $delivery);

        return to_route('office.communications.index')->with('success', __('communications.retry_queued'));
    }
}
