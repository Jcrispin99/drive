<?php

return [
    // Keep PHP and the web server's request limits above this per-file limit.
    'max_upload_size_mb' => (int) env('DRIVE_MAX_UPLOAD_SIZE_MB', 1024),

    // A trial account's files and folders are deleted for good this many days after they are uploaded or created.
    'retention_days' => (int) env('DRIVE_RETENTION_DAYS', 7),

    // Every new account, whether it signs up with email or Google, starts with this many free days.
    'trial_days' => (int) env('DRIVE_TRIAL_DAYS', 7),

    // Space a trial account may fill, counting old versions and the trash.
    'trial_storage_gb' => (int) env('DRIVE_TRIAL_STORAGE_GB', 2),

    // Where the customers are: an account's last day ends at midnight here. Dates are stored in UTC.
    'timezone' => env('DRIVE_TIMEZONE', 'America/Lima'),

    // The paid plan, charged by hand (cash, Yape, Plin or bank transfer).
    'basic' => [
        'monthly_price' => (int) env('DRIVE_BASIC_MONTHLY_PRICE', 10),
        'retention_days' => (int) env('DRIVE_BASIC_RETENTION_DAYS', 30),
        'storage_gb' => (int) env('DRIVE_BASIC_STORAGE_GB', 10),
    ],

    // Where people write to pay for Básico. WhatsApp is a full number with country code and no "+", e.g. 51987654321.
    'contact' => [
        'email' => env('DRIVE_CONTACT_EMAIL', env('MAIL_FROM_ADDRESS')),
        'whatsapp' => env('DRIVE_CONTACT_WHATSAPP'),
    ],
];
