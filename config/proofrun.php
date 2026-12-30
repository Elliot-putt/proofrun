<?php

return [
    'admin_email' => env('PROOFRUN_ADMIN_EMAIL'),

    'verify_email' => (bool) env('PROOFRUN_VERIFY_EMAIL', env('APP_ENV', 'production') !== 'local'),

    'transcript_days' => (int) env('PROOFRUN_TRANSCRIPT_DAYS', 30),

    'runner' => [
        'driver' => env('PROOFRUN_RUNNER_DRIVER', 'cloudflare'),
        'url' => env('PROOFRUN_RUNNER_URL', 'http://127.0.0.1:8787'),
        'secret' => env('PROOFRUN_RUNNER_SECRET'),
        'image' => env('PROOFRUN_RUNNER_IMAGE'),
        'timeout_seconds' => (int) env('PROOFRUN_RUN_TIMEOUT', 900),
        'poll_seconds' => (int) env('PROOFRUN_POLL_SECONDS', 10),
    ],

    'github' => [
        'api_url' => env('PROOFRUN_GITHUB_API_URL', 'https://api.github.com'),
    ],
];
