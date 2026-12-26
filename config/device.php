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
    | "send" appends the middleware to the "web" group for you. It is off by
    | default: either turn it on, or add the device.hints middleware to the
    | routes you want. Sec-CH-UA-Arch and Sec-CH-UA-Bitness can be added to
    | "request" too; they fill $device->architecture and ->bitness.
    |
    */

    'client_hints' => [
        'read' => env('DEVICE_CLIENT_HINTS', true),
        'send' => env('DEVICE_CLIENT_HINTS_SEND', false),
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
    | Insights: what's visiting
    |--------------------------------------------------------------------------
    |
    | Counts requests per day: humans, each bot category (search, AI crawler,
    | AI search, AI assistant...), and requests with no usable User-Agent.
    | Only a date, a bucket name and a number are stored; nothing personal.
    |
    | enabled            Off by default. When on, the device.insights
    |                    middleware is appended to these middleware_groups
    |                    (use [] to add it to routes yourself).
    | driver             "cache" (one counter per day and bucket, in
    |                    cache_store or the default store) or "database" (one
    |                    small table: publish the migration with
    |                    `php artisan vendor:publish --tag=device-migrations`).
    | sample_rate        Share of requests counted, 0 to 1. At 0.1, one
    |                    request in ten is counted, ten times over.
    | keep_days          Counters older than this expire (cache) or are
    |                    deleted now and then (database).
    | verify_bots        Count bots as "verified" or "unverified" with the
    |                    bot verification (device.bots below), once it has
    |                    something to go on (synced ranges, or DNS on).
    |                    Until then, and for bots that can't be verified,
    |                    buckets stay unsplit.
    |
    | Read them with `php artisan device:report`, the Pulse card or the
    | Filament widget (see the README).
    |
    */

    'insights' => [
        'enabled' => env('DEVICE_INSIGHTS', false),
        'middleware_groups' => ['web'],
        'driver' => env('DEVICE_INSIGHTS_DRIVER', 'cache'),
        'cache_store' => env('DEVICE_INSIGHTS_CACHE_STORE'),
        'connection' => env('DEVICE_INSIGHTS_DB_CONNECTION'),
        'table' => 'device_insights',
        'sample_rate' => (float) env('DEVICE_INSIGHTS_SAMPLE_RATE', 1.0),
        'keep_days' => 90,
        'verify_bots' => true,
    ],

    /*
    |--------------------------------------------------------------------------
    | Bot list updates
    |--------------------------------------------------------------------------
    |
    | `php artisan device:update` downloads the bot list published from the
    | package's repository (with its .sha256 checksum next to it), checks it
    | and stores it at "path". It's used instead of the built-in list only
    | while it's newer, so upgrading the package always wins. Nothing is
    | downloaded unless you run or schedule the command. A null path turns
    | downloaded lists off; the built-in list is then always used.
    |
    */

    'bot_list' => [
        'path' => env('DEVICE_BOT_LIST_PATH', storage_path('app/device/bots.json')),
        'url' => env('DEVICE_BOT_LIST_URL', 'https://raw.githubusercontent.com/Ruvelo/laravel-device/main/resources/bots.json'),
        'timeout' => 10,
    ],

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
    | dns_cache_ttl seconds. Lookups wait as long as the system resolver
    | does (no timeout of their own): see the README before turning DNS on.
    | The IP is $request->ip(), so set up trusted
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
            // A Content-Signal line for "User-agent: *" (https://contentsignals.org), e.g.
            // ['search' => true, 'ai-input' => true, 'ai-train' => false]. Off when null.
            'content_signal' => null,
        ],
        'llms' => [
            'title' => null, // null: app.name
            'description' => null,
            'sections' => [], // ['Docs' => [['title' => 'Guide', 'url' => 'https://...', 'description' => '...']]]
        ],
    ],

];
