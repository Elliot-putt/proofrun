<?php

return [
    'admin_email' => env('PROOFRUN_ADMIN_EMAIL'),

    'verify_email' => (bool) env('PROOFRUN_VERIFY_EMAIL', env('APP_ENV', 'production') !== 'local'),

    'transcript_days' => (int) env('PROOFRUN_TRANSCRIPT_DAYS', 30),

    'trusted_proxies' => env('PROOFRUN_TRUSTED_PROXIES'),

    'runner' => [
        'driver' => env('PROOFRUN_RUNNER_DRIVER', 'cloudflare'),
        'url' => env('PROOFRUN_RUNNER_URL', 'http://127.0.0.1:8787'),
        'secret' => env('PROOFRUN_RUNNER_SECRET'),
        'image' => env('PROOFRUN_RUNNER_IMAGE'),
        'hosts' => array_filter(array_map('trim', explode(',', (string) env('PROOFRUN_RUNNER_HOSTS', 'workers.dev')))),
        'timeout_seconds' => (int) env('PROOFRUN_RUN_TIMEOUT', 900),
        'poll_seconds' => (int) env('PROOFRUN_POLL_SECONDS', 10),
    ],

    'github' => [
        'api_url' => env('PROOFRUN_GITHUB_API_URL', 'https://api.github.com'),
    ],

    'limits' => [
        'steps' => 30,
        'log_entries' => 300,
        'screenshots' => 40,
        'screenshot_bytes' => 5 * 1024 * 1024,
        'transcript_batch' => 500,
        'transcript_events' => 5000,
        'transcript_fields' => 20,
        'transcript_text' => 20000,
        'comment' => 6000,
        'text' => [
            'summary' => 2000,
            'title' => 300,
            'detail' => 2000,
            'label' => 60,
            'log' => 2000,
            'error' => 2000,
        ],
    ],
];
