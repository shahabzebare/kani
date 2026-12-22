<?php

declare(strict_types=1);

$redis = fn (string $prefix, string $database): array => [
    'url' => env($prefix.'_URL', env('REDIS_URL')),
    'host' => env($prefix.'_HOST', env('REDIS_HOST', '127.0.0.1')),
    'username' => env($prefix.'_USERNAME', env('REDIS_USERNAME')),
    'password' => env($prefix.'_PASSWORD', env('REDIS_PASSWORD')),
    'port' => env($prefix.'_PORT', env('REDIS_PORT', '6379')),
    'database' => env($prefix.'_DB', $database),
    'max_retries' => 3,
    'backoff_algorithm' => 'decorrelated_jitter',
    'backoff_base' => 100,
    'backoff_cap' => 1000,
];

return [

    'default' => env('DB_CONNECTION', 'pgsql'),

    /*
     * PostgreSQL 16 or newer is the only supported database. The schema relies on partitions, citext, ltree, pg_trgm,
     * partial indexes and generated columns.
     */
    'connections' => [

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'kani'),
            'username' => env('DB_USERNAME', 'kani'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => 'utf8',
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
            'timezone' => 'UTC',
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    /*
     * Three connections, so each can move to its own server without a code change:
     *
     * - default: sessions, queues and locks. Must not evict keys.
     * - cache: anything that can be rebuilt. May evict keys (allkeys-lru).
     * - exam: answers of running quizzes. Must not evict keys and must use append-only files.
     */
    'redis' => [

        'client' => env('REDIS_CLIENT', 'phpredis'),

        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', 'kani:'),
            'persistent' => env('REDIS_PERSISTENT', false),
        ],

        'default' => $redis('REDIS', '0'),
        'cache' => $redis('REDIS_CACHE', '1'),
        'exam' => $redis('REDIS_EXAM', '2'),

    ],

];
