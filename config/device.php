<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | User-Agent Client Hints
    |--------------------------------------------------------------------------
    |
    | Chromium browsers (Chrome, Edge, Opera, Samsung Internet, Brave...) send
    | Sec-CH-UA-* headers that are more reliable than their frozen User-Agent.
    | "read" uses them when present. "request" is what the RequestClientHints
    | middleware asks for with Accept-CH; "critical" is also sent as
    | Critical-CH, which makes the browser retry the first request with those
    | hints (one extra round trip, once per site).
    |
    */

    'client_hints' => [
        'read' => env('DEVICE_CLIENT_HINTS', true),
        'request' => [
            'Sec-CH-UA-Platform-Version',
            'Sec-CH-UA-Model',
            'Sec-CH-UA-Full-Version-List',
            'Sec-CH-UA-Form-Factors',
        ],
        'critical' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Cache
    |--------------------------------------------------------------------------
    |
    | Every answer is kept in memory for the rest of the process. Name a cache
    | store to also share answers between requests; null keeps memory only.
    |
    */

    'cache' => [
        'store' => env('DEVICE_CACHE_STORE'),
        'ttl' => 60 * 60 * 24 * 7,
    ],

    /*
    |--------------------------------------------------------------------------
    | iPad detection
    |--------------------------------------------------------------------------
    |
    | iPads ask for desktop sites with a Mac User-Agent. The @detectIpad Blade
    | directive prints a tiny script that sets this cookie on touch-screen
    | "Macs", so later requests are recognised as iPads. Null turns it off.
    |
    */

    'ipad_cookie' => 'device_ipad',

    /*
    |--------------------------------------------------------------------------
    | Integrations
    |--------------------------------------------------------------------------
    |
    | User-Agents longer than max_length are cut before parsing. Turn off the
    | Blade directives or the $request->device() macro if they clash with
    | something in your app.
    |
    */

    'max_length' => 1000,

    'blade_directives' => true,

    'request_macro' => true,

    /*
    |--------------------------------------------------------------------------
    | Bot verification
    |--------------------------------------------------------------------------
    |
    | Anyone can send "Googlebot". Device::bot()->isVerified() checks the
    | claim against what the operator publishes: IP range files, downloaded
    | by `php artisan device:sync-bot-ranges` (schedule it weekly) into
    | ranges_path, and, only when "dns" is on, reverse + forward DNS. Nothing
    | touches the network during a request unless "dns" is on; DNS answers
    | are cached in dns_cache_store (null: the default store) for
    | dns_cache_ttl seconds. The IP is $request->ip(), so set up trusted
    | proxies if you're behind a load balancer or CDN.
    |
    */

    'bots' => [
        'verification' => [
            'ranges_path' => env('DEVICE_BOT_RANGES_PATH'), // null: storage/app/device-bot-ranges.php
            'dns' => env('DEVICE_BOT_DNS', false),
            'dns_cache_store' => null,
            'dns_cache_ttl' => 60 * 60 * 24,
            'timeout' => 15, // seconds, per file, for device:sync-bot-ranges
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AI crawler rules
    |--------------------------------------------------------------------------
    |
    | Used by the device.ai middleware and by `php artisan device:robots`.
    | A policy is "allow", "block" (403), "throttle" (429 past "throttle"
    | requests a minute, counted per bot) or "throttle:30". "policies" is
    | keyed by bot category: ai-crawler (training), ai-search, ai-assistant
    | (fetches a person asked for), search, or any other BotCategory value;
    | "others" covers every category not listed. "bots" overrides by name
    | ("GPTBot" => "block"). "only_verified" blocks bots that fail
    | verification: true for all categories, or a list of them. Everything is
    | allowed by default, so the middleware changes nothing until you say so.
    |
    | "routes" serves /robots.txt and /llms.txt from these rules (delete
    | public/robots.txt first: the web server answers before Laravel). Paths
    | in "except" are never blocked, so blocked bots can still read the rules.
    |
    */

    'ai' => [
        'policies' => [
            'ai-crawler' => 'allow',
            'ai-search' => 'allow',
            'ai-assistant' => 'allow',
            'search' => 'allow',
            'others' => 'allow',
        ],
        'bots' => [],
        'only_verified' => false,
        'throttle' => 60,
        'except' => ['robots.txt', 'llms.txt'],
        'routes' => false,
        'robots' => [
            'disallow' => [], // paths for "User-agent: *"
            'sitemap' => null, // a URL, or a list of them
        ],
        'llms' => [
            'title' => null, // null: app.name
            'description' => null,
            'sections' => [], // ['Docs' => [['title' => 'Guide', 'url' => 'https://...', 'description' => '...']]]
        ],
    ],

];
