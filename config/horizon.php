<?php

declare(strict_types=1);

use Modules\Core\Enums\Queue;

$supervisor = [
    'connection' => 'redis',
    'balance' => 'auto',
    'autoScalingStrategy' => 'time',
    'minProcesses' => 1,
    'maxTime' => 3600,
    'maxJobs' => 1000,
    'memory' => 256,
    'tries' => 3,
    'nice' => 0,
];

return [

    'name' => env('HORIZON_NAME'),
    'domain' => env('HORIZON_DOMAIN'),
    'path' => env('HORIZON_PATH', 'horizon'),
    'use' => 'default',
    'prefix' => env('HORIZON_PREFIX', env('REDIS_PREFIX', 'kani:').'horizon:'),
    'middleware' => ['web'],

    // Seconds a job may wait before Horizon reports a long wait.
    'waits' => [
        'redis:'.Queue::Exam->value => 5,
        'redis:'.Queue::Audit->value => 60,
        'redis:'.Queue::Grades->value => 60,
        'redis:'.Queue::Notifications->value => 120,
        'redis:'.Queue::Deliveries->value => 900,
        'redis:'.Queue::WhatsApp->value => 7200,
        'redis:'.Queue::Default->value => 60,
        'redis:'.Queue::Imports->value => 900,
        'long:'.Queue::Sis->value => 900,
    ],

    'trim' => [
        'recent' => 60,
        'pending' => 60,
        'completed' => 60,
        'recent_failed' => 10080,
        'failed' => 10080,
        'monitored' => 10080,
    ],

    'silenced' => [],
    'silenced_tags' => [],

    'metrics' => [
        'trim_snapshots' => [
            'job' => 24,
            'queue' => 24,
        ],
    ],

    'fast_termination' => false,
    'memory_limit' => 128,

    // Exams have workers of their own. A large import or a notification burst can't take them.
    'defaults' => [
        'exam' => [...$supervisor, 'queue' => [Queue::Exam->value], 'timeout' => 60],
        'general' => [
            ...$supervisor,
            'queue' => [
                Queue::Audit->value,
                Queue::Grades->value,
                Queue::Notifications->value,
                Queue::Default->value,
            ],
            'timeout' => 60,
        ],
        'deliveries' => [...$supervisor, 'queue' => [Queue::Deliveries->value], 'timeout' => 60, 'tries' => 1],
        'whatsapp' => [...$supervisor, 'queue' => [Queue::WhatsApp->value], 'timeout' => 120, 'tries' => 1],
        'imports' => [...$supervisor, 'queue' => [Queue::Imports->value], 'timeout' => 300, 'tries' => 1],
        // One at a time, and room for every student and enrolment of a large university.
        'sis' => [...$supervisor, 'connection' => 'long', 'queue' => [Queue::Sis->value], 'timeout' => 3600, 'tries' => 1, 'maxProcesses' => 1, 'memory' => 512],
    ],

    'environments' => [
        'production' => [
            'exam' => ['minProcesses' => 2, 'maxProcesses' => (int) env('HORIZON_EXAM_PROCESSES', 10)],
            'general' => ['maxProcesses' => (int) env('HORIZON_GENERAL_PROCESSES', 10)],
            'deliveries' => ['maxProcesses' => (int) env('HORIZON_DELIVERY_PROCESSES', 4)],
            'whatsapp' => ['maxProcesses' => 1],
            'imports' => ['maxProcesses' => (int) env('HORIZON_IMPORT_PROCESSES', 2)],
            'sis' => ['maxProcesses' => 1],
        ],
        '*' => [
            'exam' => ['maxProcesses' => 1],
            'general' => ['maxProcesses' => 4],
            'deliveries' => ['maxProcesses' => 2],
            'whatsapp' => ['maxProcesses' => 1],
            'imports' => ['maxProcesses' => 1],
            'sis' => ['maxProcesses' => 1],
        ],
    ],

];
