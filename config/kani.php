<?php

declare(strict_types=1);

return [

    /*
     * The university this installation belongs to. One installation, one database, one university.
     */
    'university' => [
        'name' => env('KANI_UNIVERSITY_NAME', 'Kani'),
    ],

    /*
     * The time zone dates are shown in. The application itself always works in UTC.
     */
    'time_zone' => env('KANI_TIME_ZONE', 'Asia/Baghdad'),

];
