<?php

declare(strict_types=1);

return [
    // How long an announcement or a post waits before people are notified, so that its author can still correct it.
    'notify_after_minutes' => 5,

    // Urgent announcements a course may have in seven days. If everything is urgent, nothing is.
    'urgent_per_week' => 3,

    // How long students may change or delete their own posts.
    'edit_minutes' => 30,

    // Posts older than this are never counted as new, for example for someone who joins a course late.
    'new_for_days' => 14,

    // Files on one announcement or post.
    'max_files' => 5,
    'max_file_bytes' => 10 * 1024 * 1024,
];
