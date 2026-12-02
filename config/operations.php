<?php

return [
    'root' => storage_path('app/operations'),
    'key' => env('SMT_BACKUP_KEY'),
    'retention_days' => (int) env('SMT_BACKUP_RETENTION_DAYS', 30),
    'alert_email' => env('SMT_OPERATIONS_ALERT_EMAIL'),
    'mysql_dump' => env('SMT_MYSQLDUMP'),
    'postgres_dump' => env('SMT_PG_DUMP'),
];
