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

    /**
     * Prices are US dollars per million tokens, from https://platform.claude.com/docs/en/about-claude/pricing
     * as of 30 December 2026. Cache writes use the five minute rate.
     */
    'costs' => [
        'usd_to_gbp' => (float) (env('PROOFRUN_USD_TO_GBP') ?: 0.7837),
        'prices' => [
            'anthropic/claude-fable-5-2' => ['input' => 8, 'output' => 40, 'cache_write' => 10, 'cache_read' => 0.2],
            'anthropic/claude-mythos-5-2' => ['input' => 8, 'output' => 40, 'cache_write' => 10, 'cache_read' => 0.2],
            'anthropic/claude-fable-5-1' => ['input' => 10, 'output' => 50, 'cache_write' => 12.5, 'cache_read' => 0.25],
            'anthropic/claude-mythos-5-1' => ['input' => 10, 'output' => 50, 'cache_write' => 12.5, 'cache_read' => 0.25],
            'anthropic/claude-fable-5' => ['input' => 10, 'output' => 50, 'cache_write' => 12.5, 'cache_read' => 1],
            'anthropic/claude-mythos-5' => ['input' => 10, 'output' => 50, 'cache_write' => 12.5, 'cache_read' => 1],
            'anthropic/claude-opus-5-6' => ['input' => 4, 'output' => 20, 'cache_write' => 5, 'cache_read' => 0.2],
            'anthropic/claude-opus-5-5' => ['input' => 4, 'output' => 20, 'cache_write' => 5, 'cache_read' => 0.2],
            'anthropic/claude-opus-5' => ['input' => 5, 'output' => 25, 'cache_write' => 6.25, 'cache_read' => 0.5],
            'anthropic/claude-opus-4-8' => ['input' => 5, 'output' => 25, 'cache_write' => 6.25, 'cache_read' => 0.5],
            'anthropic/claude-opus-4-7' => ['input' => 5, 'output' => 25, 'cache_write' => 6.25, 'cache_read' => 0.5],
            'anthropic/claude-opus-4-6' => ['input' => 5, 'output' => 25, 'cache_write' => 6.25, 'cache_read' => 0.5],
            'anthropic/claude-opus-4-5' => ['input' => 5, 'output' => 25, 'cache_write' => 6.25, 'cache_read' => 0.5],
            'anthropic/claude-sonnet-5-6' => ['input' => 2, 'output' => 10, 'cache_write' => 2.5, 'cache_read' => 0.1],
            'anthropic/claude-sonnet-5-5' => ['input' => 2, 'output' => 10, 'cache_write' => 2.5, 'cache_read' => 0.1],
            'anthropic/claude-sonnet-5' => ['input' => 2, 'output' => 10, 'cache_write' => 2.5, 'cache_read' => 0.2],
            'anthropic/claude-sonnet-4-6' => ['input' => 3, 'output' => 15, 'cache_write' => 3.75, 'cache_read' => 0.3],
            'anthropic/claude-sonnet-4-5' => ['input' => 3, 'output' => 15, 'cache_write' => 3.75, 'cache_read' => 0.3],
            'anthropic/claude-haiku-4-5' => ['input' => 1, 'output' => 5, 'cache_write' => 1.25, 'cache_read' => 0.1],
            'anthropic/claude-haiku-5-5' => ['input' => 0.1, 'output' => 0.5, 'cache_write' => 0.125, 'cache_read' => 0.01, 'long' => ['above' => 100_000, 'input' => 0.5, 'output' => 2.5, 'cache_write' => 0.625, 'cache_read' => 0.05]],
        ],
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
