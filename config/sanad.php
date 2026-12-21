<?php

return [
    'metrics' => env('SANAD_METRICS', false),
    'sample' => max(0, min(100, (int) env('SANAD_METRICS_SAMPLE', 5))),
    'queue_exports' => env('SANAD_QUEUE_EXPORTS', false) && in_array(env('QUEUE_CONNECTION', 'sync'), ['database','redis'], true),
    'export_disk' => env('SANAD_EXPORT_DISK', 'local'),
    'demo' => env('SANAD_DEMO', false),
    'backup_dir' => env('SANAD_BACKUP_DIR'),
];
