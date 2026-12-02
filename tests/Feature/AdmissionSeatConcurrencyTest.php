<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AdmissionSeatConcurrencyTest extends TestCase
{
    use CreatesEbtIntake;

    public function test_two_workers_contending_for_the_last_seat_can_only_approve_one_application(): void
    {
        $database = tempnam(sys_get_temp_dir(), 'suchana-seat-');
        $previousDatabase = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => $database]);
        DB::purge('sqlite');
        $workers = [];

        try {
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            $intake = $this->intake();
            DB::table('admission_offerings')->where('id', $intake['offering'])->update(['capacity' => 1]);
            $admin = User::factory()->create();
            DB::table('role_user')->insert(['user_id' => $admin->id, 'role_id' => DB::table('roles')->where('code', 'admin')->value('id')]);
            foreach (['ONE', 'TWO'] as $slot) {
                $application = Application::factory()->forOffering($intake['offering'], $intake['session'], $intake['version'])->create([
                    'status' => 'pending', 'tracking_number' => 'ST-WORKER-'.$slot, 'submitted_at' => now(),
                ]);
                $workers[] = $this->worker($database, $application->id, $admin->id, $slot);
            }
            foreach ($workers as $worker) {
                $worker->start();
            }
            $exits = array_map(fn (Process $worker): int => $worker->wait(), $workers);
            $this->assertEqualsCanonicalizing([0, 10], $exits,
                implode("\n", array_map(fn (Process $worker): string => $worker->getErrorOutput(), $workers)));
            $this->assertDatabaseCount('application_reviews', 1);
            $this->assertSame(1, Application::query()->where('status', 'approved')->count());
            $this->assertSame(1, Application::query()->where('status', 'pending')->count());
            $this->assertDatabaseHas('admission_offerings', ['id' => $intake['offering'], 'reserved_seats' => 1]);
        } finally {
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->stop(1);
                }
            }
            DB::purge('sqlite');
            config(['database.connections.sqlite.database' => $previousDatabase]);
            foreach ([$database.'.ONE', $database.'.TWO', $database] as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
    }

    private function worker(string $database, int $application, int $admin, string $slot): Process
    {
        $code = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            [$application, $admin, $signal, $other] = array_slice($argv, 1);
            $actor = App\Models\User::query()->findOrFail($admin);
            touch($signal);
            $deadline = microtime(true) + 7;
            while (! is_file($other)) {
                if (microtime(true) > $deadline) {
                    exit(12);
                }
                usleep(10000);
                clearstatcache(true, $other);
            }
            try {
                app(App\Support\AdmissionWorkflow::class)->review($actor, (int) $application, 'approved', null, 0);
            } catch (Illuminate\Validation\ValidationException $error) {
                exit(($error->errors()['status'][0] ?? '') === __('workflow.no_seats') ? 10 : 11);
            }
            PHP;

        return new Process([
            PHP_BINARY, '-r', $code, (string) $application, (string) $admin,
            $database.'.'.$slot, $database.'.'.($slot === 'ONE' ? 'TWO' : 'ONE'),
        ], base_path(), ['APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => ''], timeout: 15);
    }
}
