<?php

declare(strict_types=1);

return [

    /*
     * When the nightly sync with the student system starts, at the university's clock.
     */
    'nightly_at' => env('KANI_SIS_TIME', '02:00'),

    /*
     * Taking access away from many people at once waits for a person's approval, because a broken answer from the
     * student system looks the same. Up to "free" removals never wait. More than "percent" of all, or more than
     * "count", always do. So does a course of at least "free" people that loses more than half of them.
     */
    'removals' => [
        'free' => 10,
        'percent' => 5,
        'count' => 500,
        // Removals that nobody has approved by then are dropped. The next sync looks at them again.
        'hours_to_approve' => 24,
    ],

    /*
     * The list of single changes is kept for 13 months. The summary of each sync stays.
     */
    'days_to_keep_changes' => 395,

    /*
     * Offers an invented student system with this many students in the settings, to try the sync without a real one.
     * Leave it at 0 where real people work: it fills Kani with people who don't exist.
     */
    'sample_students' => (int) env('KANI_SIS_SAMPLE_STUDENTS', 0),

];
