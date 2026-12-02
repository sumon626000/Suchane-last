<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AdmissionConcurrentWritesTest extends TestCase
{
    use CreatesEbtIntake;

    public function test_concurrent_uploads_keep_one_current_document_and_retried_submissions_share_one_reference(): void
    {
        $workspace = sys_get_temp_dir().'/suchana-writes-'.Str::ulid();
        File::ensureDirectoryExists($workspace, 0700);
        $database = $workspace.'/admission.sqlite';
        touch($database);
        $previous = config('database.connections.sqlite.database');
        config(['database.connections.sqlite.database' => $database, 'filesystems.disks.admission_documents.root' => $workspace.'/storage/app/admission-documents']);
        DB::purge('sqlite');
        Storage::forgetDisk('admission_documents');

        try {
            $this->artisan('migrate', ['--force' => true])->assertSuccessful();
            $intake = $this->intake();
            $draft = $this->openDraft();
            $student = $intake['student']->id;
            $photos = $this->race($workspace, $database, $draft->id, $student, 'photo');
            $this->assertNotSame($photos[0]['url'], $photos[1]['url']);
            $this->assertDatabaseCount('application_documents', 2);
            $current = DB::table('application_documents')->where('kind', 'photo')->whereNull('superseded_at')->sole();
            $this->assertSame(2, $current->version);
            $this->get(route('account.ebt.documents.show', [$draft->id, $current->id]))->assertOk()->assertHeader('Content-Type', 'image/png');

            foreach (['signature' => [100, 80], 'nid' => [260, 200]] as $kind => [$width, $height]) {
                $this->postJson(route('account.ebt.documents.store', [$draft->id, $kind]), [
                    'file' => UploadedFile::fake()->image('sample.png', $width, $height),
                ])->assertCreated();
            }
            $data = $this->formData($intake['district'], $intake['upazila']);
            $this->putJson(route('account.ebt.update', $draft->id), $this->requestData($draft, $data, 'review') + ['consent' => '1'])->assertOk();

            $submissions = $this->race($workspace, $database, $draft->id, $student, 'submit');
            $reference = $submissions[0]['reference'];
            $this->assertMatchesRegularExpression('/^ST-[A-F0-9]{32}$/', $reference);
            $this->assertSame($reference, $submissions[1]['reference']);
            $this->assertDatabaseHas('applications', ['id' => $draft->id, 'status' => 'pending', 'tracking_number' => $reference]);
            $this->assertDatabaseCount('application_reviews', 1);
            $this->assertSame(1, DB::table('notification_deliveries')->where('event_code', 'application_student')->count());
        } finally {
            Storage::forgetDisk('admission_documents');
            DB::purge('sqlite');
            config(['database.connections.sqlite.database' => $previous]);
            File::deleteDirectory($workspace);
        }
    }

    /** @return list<array<string, mixed>> */
    private function race(string $workspace, string $database, int $application, int $student, string $action): array
    {
        $script = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            [$operation, $application, $student, $marker, $other] = array_slice($argv, 1);
            $actor = App\Models\User::query()->findOrFail($student);
            touch($marker);
            $end = microtime(true) + 8;
            while (! is_file($other)) {
                if (microtime(true) > $end) {
                    exit(24);
                }
                usleep(10000);
                clearstatcache(true, $other);
            }
            $isUpload = $operation === 'photo';
            $request = Illuminate\Http\Request::create(
                '/', 'POST', $isUpload ? [] : ['submission' => 'initial'], [],
                $isUpload ? ['file' => Illuminate\Http\UploadedFile::fake()->image('sample.png', 300, 300)] : [],
                ['HTTP_ACCEPT' => 'application/json'],
            );
            $request->setUserResolver(fn () => $actor);
            $response = $isUpload
                ? app(App\Http\Controllers\EbtDocumentController::class)->store($request, (int) $application, 'photo')
                : app(App\Http\Controllers\EbtApplicationController::class)->submit($request, (int) $application);
            echo $response->getContent();
            exit($response->getStatusCode() === ($isUpload ? 201 : 200) ? 0 : 25);
            PHP;

        $workers = [];
        try {
            foreach (['one' => 'two', 'two' => 'one'] as $slot => $other) {
                $process = new Process([PHP_BINARY, '-r', $script, $action, (string) $application, (string) $student,
                    "$workspace/$action-$slot", "$workspace/$action-$other"], base_path(), [
                        'APP_ENV' => 'testing', 'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database, 'DB_URL' => '',
                        'LARAVEL_STORAGE_PATH' => $workspace.'/storage',
                    ], timeout: 20);
                $process->start();
                $workers[] = $process;
            }
            $results = [];
            foreach ($workers as $process) {
                $this->assertSame(0, $process->wait(), $process->getErrorOutput().$process->getOutput());
                $results[] = json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
            }

            return $results;
        } finally {
            foreach ($workers as $process) {
                if ($process->isRunning()) {
                    $process->stop(1);
                }
            }
        }
    }
}
