<?php

declare(strict_types=1);

return [

    /*
     * Argon2id reads the whole password. Bcrypt stops at 72 bytes, which is 36 Kurdish or Arabic letters.
     * The cost is the minimum OWASP recommends, because a whole year group signs in minutes before an exam.
     */
    'driver' => 'argon2id',

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
    ],

    'argon' => [
        'memory' => (int) env('ARGON_MEMORY', 19456),
        'threads' => 1,
        'time' => (int) env('ARGON_TIME', 2),
    ],

];
