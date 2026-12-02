<?php

namespace App\Support;

use App\Mail\PortalMessage;
use App\Models\PortalEntry;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use stdClass;
use Throwable;

class CommunicationOutbox
{
    public const array Events = ['registered', 'application_student', 'application_office', 'application_status', 'payment_received', 'certificate', 'notice', 'support', 'operational_alert'];

    public const array States = ['queued', 'sending', 'sent', 'simulated', 'uncertain', 'failed', 'skipped'];

    public const array Variables = ['name', 'reference', 'link', 'title', 'status'];

    public function forUser(string $event, string $key, User $user, array $values = [], ?int $notice = null): void
    {
        $this->queue($event, $key, $user->email, $user->preferredLocale(), $values + ['name' => $user->name], $user->id, $notice);
    }

    public function forOffice(string $event, string $key, array $values): void
    {
        $configured = DB::table('portal_settings')->where('key', 'support_email')->value('value');
        $address = $configured ? json_decode($configured, true) : 'help@suchana.bd';
        $this->queue($event, $key, is_string($address) ? $address : '', 'bn', $values);
    }

    public function forOperator(string $key, string $address, array $values): void
    {
        $this->queue('operational_alert', $key, $address, 'bn', $values);
    }

    private function queue(string $event, string $key, string $address, string $locale, array $values, ?int $recipient = null, ?int $notice = null): void
    {
        $template = DB::table('notification_templates')->where(['event_code' => $event, 'channel' => 'mail', 'locale' => $locale])->first();
        $masked = [];
        foreach (self::Variables as $variable) {
            $masked['{{'.$variable.'}}'] = (string) ($values[$variable] ?? '');
        }
        $subject = strtr($template?->subject ?? __('communications.subject_'.$event, [], $locale), $masked);
        $subject = mb_substr(trim(str_replace(["\n", "\r"], ' ', $subject)), 0, 220);
        $message = strtr($template?->message ?? __('communications.body_'.$event, [], $locale), $masked);
        $allowed = ($template?->is_active ?? true) && filter_var($address, FILTER_VALIDATE_EMAIL);
        DB::table('notification_deliveries')->insertOrIgnore([
            'notification_template_id' => $template?->id, 'recipient_user_id' => $recipient, 'delivery_key' => $key,
            'event_code' => $event, 'channel' => 'mail', 'locale' => $locale, 'status' => $allowed ? 'queued' : 'skipped',
            'failure_code' => $allowed ? null : 'disabled_or_missing_address',
            'encrypted_destination' => $allowed ? Crypt::encryptString($address) : null,
            'encrypted_payload' => $allowed ? Crypt::encryptString(json_encode(['subject' => $subject, 'message' => $message, 'notice' => $notice, 'recipient' => $recipient], JSON_THROW_ON_ERROR)) : null,
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function work(): int
    {
        $this->expandNotice();
        DB::table('notification_deliveries')->where('status', 'sending')->where('processing_started_at', '<', now()->subMinutes(15))
            ->update(['status' => 'uncertain', 'failure_code' => 'worker_interrupted', 'updated_at' => now()]);
        $ids = DB::table('notification_deliveries')->where('status', 'queued')->orderBy('id')->limit(25)->pluck('id');
        foreach ($ids as $id) {
            $this->send($id);
        }

        return $ids->count();
    }

    public function retry(int $id, bool $confirmed): bool
    {
        $retriable = $confirmed ? ['failed', 'uncertain'] : ['failed'];

        return DB::table('notification_deliveries')->where('id', $id)->whereIn('status', $retriable)
            ->whereNotNull('encrypted_payload')->where('attempts', '<', 5)
            ->update(['status' => 'queued', 'failure_code' => null, 'processing_started_at' => null, 'updated_at' => now()]) === 1;
    }

    private function send(int $id): void
    {
        $query = DB::table('notification_deliveries')->where('id', $id);
        if ((clone $query)->where('status', 'queued')->increment('attempts', 1, [
            'status' => 'sending', 'processing_started_at' => now(), 'updated_at' => now(),
        ]) !== 1) {
            return;
        }
        $row = $query->first();
        try {
            $address = Crypt::decryptString((string) $row->encrypted_destination);
            $payload = json_decode(Crypt::decryptString((string) $row->encrypted_payload), true, flags: JSON_THROW_ON_ERROR);
        } catch (Throwable) {
            $this->finish($row, 'failed', 'unreadable_message');

            return;
        }

        if ((($payload['recipient'] ?? $row->recipient_user_id) && ! DB::table('users')->where('id', $payload['recipient'] ?? $row->recipient_user_id)->where('is_active', true)->where('email', $address)->exists())
            || ($payload['notice'] && ! PortalEntry::published()->where('kind', PortalSection::Notices->value)->whereKey($payload['notice'])->exists())) {
            $this->finish($row, 'skipped', 'recipient_or_notice_unavailable');

            return;
        }
        $domain = parse_url(config('app.url'), PHP_URL_HOST) ?: 'suchana.local';
        try {
            $result = Mail::to($address)->locale($row->locale)
                ->send(new PortalMessage($payload['subject'], $payload['message'], hash('sha256', $row->delivery_key).'@'.$domain));
            if ($result === null) {
                $this->finish($row, 'failed', 'transport_did_not_send');

                return;
            }
        } catch (Throwable) {
            $this->finish($row, 'uncertain', 'transport_result_unknown');

            return;
        }
        $driver = config('mail.mailers.'.config('mail.default').'.transport');
        $status = match ($driver) {
            'array', 'log' => 'simulated',
            'failover', 'roundrobin' => 'uncertain',
            default => 'sent',
        };
        $this->finish($row, $status, $status === 'uncertain' ? 'composite_transport' : null);
    }

    private function finish(stdClass $row, string $status, ?string $reason): void
    {
        DB::table('notification_deliveries')->where('id', $row->id)->where('status', 'sending')->where('attempts', $row->attempts)
            ->update(['status' => $status, 'failure_code' => $reason, 'sent_at' => $status === 'sent' ? now() : null, 'updated_at' => now()]);
    }

    private function expandNotice(): void
    {
        DB::transaction(function (): void {
            $broadcast = DB::table('notice_broadcasts')->where('status', 'queued')->orderBy('id')->lockForUpdate()->first();
            if (! $broadcast) {
                return;
            }
            $records = DB::table('notice_broadcasts')->where('id', $broadcast->id);
            $notice = PortalEntry::published()->where('kind', PortalSection::Notices->value)->find($broadcast->portal_entry_id);
            if (! $notice) {
                $records->update(['status' => 'cancelled', 'updated_at' => now()]);

                return;
            }
            $users = User::query()->where('is_active', true)->where('id', '>', $broadcast->last_user_id)->where('id', '<=', $broadcast->maximum_user_id)
                ->orderBy('id')->limit(150)->get(['id', 'name', 'email', 'preferred_locale']);
            foreach ($users as $user) {
                $this->forUser('notice', 'notice:'.$notice->id.':'.$user->id, $user, [
                    'title' => $user->preferredLocale() === 'bn' ? $notice->title_bn : $notice->title_en,
                    'link' => route('portal.entry', ['notices', $notice->slug]),
                ], $notice->id);
            }
            $records->update([
                'last_user_id' => $users->last()?->id ?? $broadcast->last_user_id,
                'status' => $users->count() < 150 ? 'expanded' : 'queued', 'updated_at' => now(),
            ]);
        }, 5);
    }
}
