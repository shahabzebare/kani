<?php

declare(strict_types=1);

return [

    'default' => env('CACHE_STORE', 'redis'),

    'stores' => [

        'array' => [
            'driver' => 'array',
            'serialize' => false,
        ],

        // Locks live on the durable server: an evicted lock is a lost lock.
        'redis' => [
            'driver' => 'redis',
            'connection' => 'cache',
            'lock_connection' => 'default',
        ],

    ],

    'prefix' => env('CACHE_PREFIX', 'cache:'),

    // Classes the cache may unserialize. Cache arrays and scalars, not objects.
    'serializable_classes' => false,

];
