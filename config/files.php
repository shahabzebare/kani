<?php

declare(strict_types=1);

return [

    /*
     * The Laravel disk file contents are stored on. On a remote disk such as S3, downloads are redirected to a
     * signed address, so the bytes never pass through PHP.
     */
    'disk' => env('FILES_DISK', env('FILESYSTEM_DISK', 'local')),

    /*
     * The largest upload of the site, in bytes. PHP and the web server must allow at least this much.
     */
    'max_bytes' => (int) env('FILES_MAX_BYTES', 100 * 1024 * 1024),

    /*
     * How many files one person may upload in ten minutes.
     */
    'uploads_per_ten_minutes' => 100,

    /*
     * An upload that no form saves is deleted after this many hours.
     */
    'temporary_hours' => 24,

    /*
     * Programs that run when a Windows or Android user opens them.
     */
    'blocked_extensions' => ['exe', 'msi', 'bat', 'cmd', 'com', 'scr', 'ps1', 'vbs', 'jar', 'dll', 'apk'],

];
