<?php

// The workflow stages a short-lived, token-bound copy outside Laravel's routes.
// It accepts only the fixed deployment phases and is removed by the workflow.
declare(strict_types=1);
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

header('Content-Type: application/json');
header('Cache-Control: no-store');
$token = $_SERVER['HTTP_X_DEPLOYMENT_TOKEN'] ?? '';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || time() > __EXPIRES_AT__
    || ! hash_equals('__TOKEN_HASH__', hash('sha256', $token))) {
    http_response_code(404);
    exit;
}
$phase = $_POST['phase'] ?? '';
if (! in_array($phase, ['prepare', 'finalize', 'rollback'], true)) {
    http_response_code(400);
    exit;
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$reference = '__TOKEN_HASH__';
$directory = storage_path('app/private/deployments/'.$reference);
$stateFile = $directory.'/prepared.json';
$step = 'bootstrap';
try {
    if ($phase === 'prepare') {
        $step = 'maintenance';
        if (Artisan::call('down', ['--retry' => 60]) !== 0) {
            throw new RuntimeException('maintenance');
        }
        $step = 'database_backup';
        File::ensureDirectoryExists($directory, 0700);
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('unsupported_database');
        }
        $pdo = $connection->getPdo();
        $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM);
        $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $pdo->beginTransaction();
        try {
            $sql = "SET FOREIGN_KEY_CHECKS=0;\n";
            foreach ($tables as $tableRow) {
                $table = $tableRow[0];
                if (! preg_match('/^[a-zA-Z0-9_]+$/D', $table)) {
                    throw new RuntimeException('table_name');
                }
                $create = $pdo->query('SHOW CREATE TABLE `'.$table.'`')->fetch(PDO::FETCH_NUM)[1];
                $sql .= 'DROP TABLE IF EXISTS `'.$table."`;\n".$create.";\n";
                $query = $pdo->query('SELECT * FROM `'.$table.'`');
                while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
                    $values = array_map(fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value), array_values($row));
                    $columns = array_map(fn ($column) => '`'.str_replace('`', '``', $column).'`', array_keys($row));
                    $sql .= 'INSERT INTO `'.$table.'` ('.implode(',', $columns).') VALUES ('.implode(',', $values).");\n";
                    if (strlen($sql) > 64 * 1024 * 1024) {
                        throw new RuntimeException('backup_size');
                    }
                }
                $query->closeCursor();
            }
            $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
        $encrypted = Crypt::encryptString($sql);
        $backup = $directory.'/database.sql.encrypted';
        if (file_put_contents($backup, $encrypted, LOCK_EX) !== strlen($encrypted)
            || ! hash_equals(hash('sha256', $sql), hash('sha256', Crypt::decryptString(file_get_contents($backup))))) {
            throw new RuntimeException('backup_verification');
        }
        chmod($backup, 0600);
        file_put_contents($stateFile, json_encode(['backup' => basename($backup), 'checksum' => hash_file('sha256', $backup)], JSON_THROW_ON_ERROR), LOCK_EX);
        echo json_encode(['ok' => true, 'phase' => $phase, 'backup' => basename($backup), 'bytes' => filesize($backup)], JSON_THROW_ON_ERROR);
    } elseif ($phase === 'finalize') {
        $step = 'backup_check';
        $state = is_file($stateFile) ? json_decode(file_get_contents($stateFile), true, flags: JSON_THROW_ON_ERROR) : null;
        if (! $state || ! hash_equals($state['checksum'], hash_file('sha256', $directory.'/'.$state['backup']))) {
            throw new RuntimeException('backup_missing');
        }
        $step = 'cache_clear';
        foreach (['config:clear', 'route:clear', 'view:clear'] as $command) {
            if (Artisan::call($command) !== 0) {
                throw new RuntimeException($step);
            }
        }
        $step = 'migrate';
        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new RuntimeException($step);
        }
        $step = 'demo_sessions';
        if (Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoAdmissionSessionsSeeder', '--force' => true]) !== 0) {
            throw new RuntimeException($step);
        }
        $step = 'public_information';
        if (Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\PublicInformationFeatureSeeder', '--force' => true]) !== 0) {
            throw new RuntimeException($step);
        }
        $step = 'resume';
        Artisan::call('up');
        echo json_encode(['ok' => true, 'phase' => $phase, 'demo_sessions' => DB::table('admission_sessions')->where('code', 'like', 'demo-driving-session-%')->count()], JSON_THROW_ON_ERROR);
    } else {
        foreach (['config:clear', 'route:clear', 'view:clear', 'up'] as $command) {
            Artisan::call($command);
        }
        echo json_encode(['ok' => true, 'phase' => $phase], JSON_THROW_ON_ERROR);
    }
} catch (Throwable $exception) {
    if ($phase === 'prepare') {
        Artisan::call('up');
    }
    http_response_code(500);
    echo json_encode(['ok' => false, 'phase' => $phase, 'step' => $step, 'reference' => substr($reference, 0, 12)], JSON_THROW_ON_ERROR);
}
