<?php

return [
    'description' => 'AI browser testing for merged pull requests, after they are deployed.',

    'image' => [
        'path' => 'images/social-card.png',
        'width' => 1200,
        'height' => 630,
        'alt' => 'Proofrun: merged, deployed, proven. AI browser testing for every merged pull request, after it is deployed.',
    ],

    'logo' => 'images/icon-512.png',

    'features' => [
        'Starts a browser test when your pipeline reports that a merged pull request is deployed',
        'An AI model reads the pull request title, description and diff to decide what to check',
        'Drives a real Chromium browser through Playwright, with no test scripts to write',
        'Posts the verdict, the steps taken and screenshots as a comment on the pull request',
        'Passwords are passed to the browser as named secrets that the model never sees',
        'The test browser can only reach the hosts you allow',
        'Works with your own AI provider key',
        'Sends failed runs to Slack',
        'Can open a draft pull request with a suggested fix for a failed run',
    ],

    'pages' => [
        'welcome' => [
            'title' => 'AI browser testing after every deploy',
            'description' => 'Proofrun is automated QA for merged pull requests. When your deploy goes live, an AI reads the change, tests it in a real browser and posts the verdict, steps and screenshots on the pull request. No test scripts. Free and self-hosted.',
            'index' => true,
        ],
        'login' => [
            'title' => 'Log in',
            'description' => 'Log in to Proofrun to see your test runs, projects and connections.',
        ],
        'register' => [
            'title' => 'Register',
            'description' => 'Create a Proofrun account to test merged pull requests in a real browser after each deploy.',
        ],
    ],
];
