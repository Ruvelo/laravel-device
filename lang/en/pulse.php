<?php

declare(strict_types=1);

/*
| The Laravel Pulse card. Publish with php artisan vendor:publish --tag=device-lang
| and edit lang/vendor/device/{locale}/pulse.php.
*/

return [
    'title' => 'Visitors',
    'details' => 'past :count day, by Laravel Device|past :count days, by Laravel Device',
    'off' => 'Insights are off: set DEVICE_INSIGHTS=true.',
    'humans' => 'Humans',
    'bots' => 'Bots',
    'ai_bots' => 'AI bots',
    'visitor' => 'Visitor',
    'requests' => 'Requests',
    'share' => 'Share',

    // The rows: humans, unknown, and each bot category, verified or not
    'unknown' => 'Unknown',
    'categories' => [
        'search' => 'Search engine',
        'ai-crawler' => 'AI crawler',
        'ai-search' => 'AI search',
        'ai-assistant' => 'AI assistant',
        'social' => 'Link preview',
        'seo' => 'SEO tool',
        'monitoring' => 'Monitoring',
        'feed' => 'Feed reader',
        'archiver' => 'Archiver',
        'tool' => 'HTTP client',
        'other' => 'Other bot',
    ],
    'verified' => ':label (verified)',
    'unverified' => ':label (unverified)',
];
