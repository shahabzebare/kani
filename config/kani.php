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

    /*
     * Rules for accounts and sign-in. Durations are in minutes.
     */
    'accounts' => [
        // two: own and father's name. three: also the family name. full: all four.
        'name_format' => env('KANI_NAME_FORMAT', 'three'),

        'password_min_length' => 8,
        // How many earlier passwords can't be used again, 0 to 10.
        'password_history' => 0,

        // This many wrong passwords within the window lock the account for a while. 0 turns locking off.
        'lockout_threshold' => 10,
        'lockout_window' => 15,
        'lockout_duration' => 15,

        'reset_link_lifetime' => 60,

        // Whether student and staff numbers stay on an anonymised account, so transcripts can still be matched.
        'keep_numbers_on_anonymise' => true,
    ],

];
