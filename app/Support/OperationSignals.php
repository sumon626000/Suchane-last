<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class OperationSignals
{
    public const array Events = ['http_failure', 'pdf_failure', 'backup_failure', 'scheduled_failure', 'job_failure', 'mail_recovery_failure'];

    public function record(string $category, ?string $reference = null, ?string $route = null): void
    {
        if (! in_array($category, self::Events, true)) {
            return;
        }
        $reference = $reference && Str::isUlid($reference) ? $reference : (string) Str::ulid();
        $route = $route && preg_match('/^[A-Za-z0-9_.-]{1,100}$/D', $route) ? $route : null;
        try {
            Log::channel('operations')->warning('operations.signal', ['category' => $category, 'reference' => $reference, 'route' => $route]);
        } catch (Throwable) {
            // The signal database remains useful if the log volume is unavailable.
        }
        try {
            DB::table('operation_events')->insert(['category' => $category, 'reference' => $reference, 'route_name' => $route, 'created_at' => now()]);
        } catch (Throwable) {
            // The structured log remains available if the database is down.
        }
    }

    /** @return array{database:bool, storage:bool, backup_key:bool} */
    public function health(): array
    {
        try {
            $active = DB::selectOne('SELECT 1 AS reachable') !== null;
        } catch (Throwable) {
            $active = false;
        }
        try {
            $root = config('operations.root');
            File::ensureDirectoryExists($root, 0700);
            $storage = is_writable($root) && is_writable(storage_path('app'));
        } catch (Throwable) {
            $storage = false;
        }

        return ['database' => $active, 'storage' => $storage, 'backup_key' => app(BackupEnvelope::class)->configured()];
    }

    public function check(): int
    {
        $health = $this->health();
        if (! $health['database']) {
            $this->record('scheduled_failure', route: 'operations.check');

            return 0;
        }
        $time = now('Asia/Dhaka');
        $expected = $time->hour >= 3 ? $time->toDateString() : $time->copy()->subDay()->toDateString();
        $backups = DB::table('operation_backups');
        (clone $backups)->where('status', 'running')->where('started_at', '<=', now()->subMinutes(40))->update([
            'status' => 'failed', 'failure_code' => 'archive_timeout', 'finished_at' => now(), 'updated_at' => now(),
        ]);
        $scheduled = (clone $backups)->whereNotNull('schedule_date')->where('status', 'ready')
            ->where('schedule_date', '>=', $expected)->latest('schedule_date')->value('id');
        $missed = ! $scheduled || ! is_file(app(OperationsBackup::class)->artifact($scheduled));
        $events = DB::table('operation_events')->where('created_at', '>=', now()->subMinutes(30))
            ->groupBy('category')->selectRaw('category, count(*) as total')->pluck('total', 'category');
        $amounts = [
            'storage_unhealthy' => $health['storage'] ? 0 : 1,
            'backup_key_required' => $health['backup_key'] ? 0 : 1,
            'backup_missed' => $missed ? 1 : 0,
            'backup_failure' => (clone $backups)->where('status', 'failed')->where('finished_at', '>=', now()->subDay())->count(),
            'mail_unresolved' => DB::table('notification_deliveries')->whereIn('status', ['failed', 'uncertain'])->count()
                + (int) $events->get('mail_recovery_failure', 0),
            'payment_unresolved' => DB::table('payment_attempts')->where(function ($query): void {
                $query->where('status', 'mismatch')->orWhere(fn ($open) => $open->whereIn('status', ApplicationPayments::Open)->where('created_at', '<=', now()->subMinutes(30)));
            })->count(),
            'job_failure' => max(DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count(), (int) $events->get('job_failure', 0)),
            'scheduled_failure' => (int) $events->get('scheduled_failure', 0),
            'http_failure' => $events->get('http_failure', 0) >= 3 ? (int) $events->get('http_failure') : 0,
            'pdf_failure' => $events->get('pdf_failure', 0) >= 2 ? (int) $events->get('pdf_failure') : 0,
        ];
        foreach ($amounts as $category => $occurrences) {
            $this->incident($category, $occurrences);
        }
        DB::table('operation_events')->where('created_at', '<', now()->subDays(30))->delete();

        return count(array_filter($amounts));
    }

    private function incident(string $category, int $amount): void
    {
        DB::transaction(function () use ($category, $amount): void {
            $rows = DB::table('operation_incidents')->where('category', $category);
            $current = (clone $rows)->lockForUpdate()->first();
            if ($amount === 0) {
                if ($current && $current->resolved_at === null) {
                    $rows->update(['occurrences' => 0, 'checked_at' => now(), 'resolved_at' => now()]);
                }

                return;
            }
            if ($current && $current->resolved_at === null) {
                $rows->update(['occurrences' => $amount, 'checked_at' => now()]);

                return;
            }
            $generation = $current ? $current->generation + 1 : 1;
            DB::table('operation_incidents')->updateOrInsert(['category' => $category], [
                'generation' => $generation, 'occurrences' => $amount, 'started_at' => now(), 'checked_at' => now(),
                'acknowledged_at' => null, 'resolved_at' => null,
            ]);
            $address = config('operations.alert_email');
            if (is_string($address) && filter_var($address, FILTER_VALIDATE_EMAIL)) {
                app(CommunicationOutbox::class)->forOperator('ops:'.$category.':'.$generation, $address, [
                    'status' => __('operations.'.$category, [], 'bn'),
                    'link' => route('office.operations.index'),
                ]);
            }
        }, 5);
    }
}
