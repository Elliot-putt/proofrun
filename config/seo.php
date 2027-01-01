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

    'faq' => [
        [
            'question' => 'What is Proofrun?',
            'answer' => 'Proofrun is an automated QA tool for merged pull requests. When your deploy goes live, an AI model reads the change, tests it in a real browser and posts the verdict, the steps it took and screenshots on the pull request.',
        ],
        [
            'question' => 'Do I need to write test scripts?',
            'answer' => 'No. The AI model reads the pull request title, description and diff and decides what to check. You can add instructions about how to get around your app.',
        ],
        [
            'question' => 'When does a test run?',
            'answer' => 'After your pipeline, or a GitHub deployment status, reports that a deploy containing the merge commit is live. A merge on its own never starts a test.',
        ],
        [
            'question' => 'Does it replace unit or end-to-end tests?',
            'answer' => 'No. It checks the change you just shipped in a real browser. Keep your existing tests for behaviour that must be checked the same way every time.',
        ],
        [
            'question' => 'Can the AI see my test account passwords?',
            'answer' => 'No. Passwords are passed to the browser as named secrets, so the model only sees their names. Use test accounts on a test environment.',
        ],
        [
            'question' => 'Which AI models can I use?',
            'answer' => 'You bring your own key for Anthropic, OpenAI, Gemini, AWS Bedrock, OpenRouter, Mistral, Groq, xAI or DeepSeek. Cloudflare Workers AI needs no key.',
        ],
        [
            'question' => 'What does it cost?',
            'answer' => 'Proofrun is free and MIT licensed, and you host it yourself. You pay your AI provider for usage, and running browsers on Cloudflare needs the Workers Paid plan.',
        ],
    ],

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
        'how-it-works' => [
            'title' => 'How AI testing after deployment works',
            'description' => 'How Proofrun tests a merged pull request: it waits for your deploy, reads the change, checks it in a real Chromium browser and reports back on the pull request.',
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
