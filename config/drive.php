<?php

return [
    // Keep PHP and the web server's request limits above this per-file limit.
    'max_upload_size_mb' => (int) env('DRIVE_MAX_UPLOAD_SIZE_MB', 1024),

    // Files and folders are deleted for good this many days after they are uploaded or created.
    'retention_days' => (int) env('DRIVE_RETENTION_DAYS', 7),

    // Every new account, whether it signs up with email or Google, starts with this many free days.
    'trial_days' => (int) env('DRIVE_TRIAL_DAYS', 7),
];
