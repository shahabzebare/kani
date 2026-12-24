<?php

declare(strict_types=1);

return [

    'default' => env('QUEUE_CONNECTION', 'redis'),

    'connections' => [

        'sync' => [
            'driver' => 'sync',
        ],

        // Queue names are in Modules\Core\Enums\Queue, workers in config/horizon.php.
        'redis' => [
            'driver' => 'redis',
            'connection' => 'default',
            'queue' => 'default',
            'retry_after' => 330, // longer than the longest worker timeout in config/horizon.php
            'block_for' => null,
            'after_commit' => true,
        ],

        // For jobs that may take up to an hour. The same Redis, only the time until a job counts as lost differs.
        'long' => [
            'driver' => env('QUEUE_CONNECTION', 'redis'),
            'connection' => 'default',
            'queue' => 'sis',
            'retry_after' => 3660,
            'block_for' => null,
            'after_commit' => true,
        ],

    ],

    'batching' => [
        'database' => env('DB_CONNECTION', 'pgsql'),
        'table' => 'job_batches',
    ],

    'failed' => [
        'driver' => 'database-uuids',
        'database' => env('DB_CONNECTION', 'pgsql'),
        'table' => 'failed_jobs',
    ],

];
