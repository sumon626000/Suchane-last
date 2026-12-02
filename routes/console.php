<?php

use App\Support\ApplicationPayments;
use App\Support\CommunicationOutbox;
use App\Support\OperationsBackup;
use App\Support\OperationSignals;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:reconcile', function (ApplicationPayments $payments): void {
    $this->info(__('payments.checked_count', ['count' => $payments->queued()]));
})->purpose('Verify pending admission payment attempts with their merchant gateway');

Schedule::command('payments:reconcile')->everyFiveMinutes()->withoutOverlapping(10);

Artisan::command('communications:deliver', function (CommunicationOutbox $outbox): void {
    $this->info(__('communications.processed', ['count' => $outbox->work()]));
})->purpose('Process pending Suchana communications');

Schedule::command('communications:deliver')->everyMinute()->withoutOverlapping(15);
Schedule::call(fn (): int => DB::table('password_recovery_codes')->where('expires_at', '<=', now())->delete())
    ->name('password-recovery-prune')->hourly();

Artisan::command('operations:backup {--scheduled} {--retry-failed}', function (OperationsBackup $backup): int {
    $scheduled = $this->option('scheduled') ? now('Asia/Dhaka')->toDateString() : null;
    $this->line($backup->queue(scheduleDate: $scheduled, retryFailed: $this->option('retry-failed')));

    return 0;
})->purpose('Queue an encrypted database and media backup');

Artisan::command('operations:backup-work', function (OperationsBackup $backup): int {
    $id = $backup->work();
    if ($id) {
        $this->line($id);
    }

    return 0;
})->purpose('Process a queued encrypted backup');

Artisan::command('operations:restore {archive} {name}', function (OperationsBackup $backup): int {
    try {
        $this->line($backup->restore($this->argument('archive'), $this->argument('name')));

        return 0;
    } catch (Throwable) {
        $this->error(__('operations.restore_failed'));

        return 1;
    }
})->purpose('Verify and extract a backup into a new isolated restore directory');

Artisan::command('operations:check', function (OperationSignals $signals): int {
    $this->line((string) $signals->check());

    return 0;
})->purpose('Evaluate backup, worker, storage, mail and payment signals');

Artisan::command('operations:expire-backups', function (OperationsBackup $backup): int {
    $this->line((string) $backup->expire());

    return 0;
})->purpose('Expire encrypted artifacts past the retention period');

Schedule::command('operations:backup --scheduled')->dailyAt('02:00')->timezone('Asia/Dhaka')->withoutOverlapping(30);
Schedule::command('operations:backup-work')->everyMinute()->withoutOverlapping(40)->runInBackground();
Schedule::command('operations:check')->everyFiveMinutes()->withoutOverlapping(15);
Schedule::command('operations:expire-backups')->hourly()->withoutOverlapping(15);
