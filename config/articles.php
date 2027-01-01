<?php

declare(strict_types=1);

return [

    'retired' => [
        'replace-laravel-mix-with-vite',
        'simplifying-my-blog-laravel-folio-sushi',
        'build-a-chat-room-using-tall-stack-and-websockets',
        'torchlight-code-highlighting-in-a-markdown-wysiwyg',
    ],

    'articles' => [
        'php-8-2-end-of-life-laravel' => [
            'title' => 'PHP 8.2 End of Life: What to Check on Your PHP Servers',
            'short_title' => 'PHP 8.2 end of life',
            'h1' => 'PHP 8.2 end of life and the November 2026 security release: what to check',
            'description' => 'PHP 8.2 reached end of life on 31 December 2026, and PHP 8.2.37 is the last 8.2 release. How to check which PHP your servers run, and upgrade PHP and Laravel.',
            'published_at' => '2026-11-19T14:20:00+00:00',
            'updated_at' => '2027-01-01T04:30:00+00:00',
            'published' => true,
        ],
        'php-8-6-laravel' => [
            'title' => 'PHP 8.6 for Laravel: should you upgrade yet?',
            'short_title' => 'PHP 8.6 for Laravel',
            'h1' => "PHP 8.6 for Laravel: what's new, and should you upgrade yet?",
            'description' => "Laravel 13 now supports PHP 8.6, and Laravel 12 stops at 8.5. Here's what's useful in a Laravel app, what might break, and what to check before you upgrade.",
            'published_at' => '2026-11-20T00:20:00+00:00',
            'updated_at' => '2027-01-01T04:30:00+00:00',
            'published' => true,
            'faqs' => [
                [
                    'question' => 'Does Laravel 13 support PHP 8.6?',
                    'answer' => 'Yes. When I checked on 1 January 2027, the [Laravel support table](https://laravel.com/docs/13.x/releases#support-policy) listed PHP 8.3 to 8.6 for Laravel 13. Laravel 12 stops at PHP 8.5.',
                ],
                [
                    'question' => 'Composer lets me install PHP 8.6. Is that enough?',
                    'answer' => 'No. Composer only checks version constraints. Laravel 12\'s constraint allows 8.6, but Laravel doesn\'t list it. For production, wait until Laravel lists 8.6 for your version, `composer why-not php 8.6.0` lists no packages, and your tests pass on 8.6.',
                ],
                [
                    'question' => 'Should I skip 8.5 and go straight to 8.6?',
                    'answer' => 'On Laravel 13, yes, if your packages and host are ready. On Laravel 12, no, because Laravel lists PHP 8.2 to 8.5 for it. If you need to leave PHP 8.2 now, move to 8.4 or 8.5, which Laravel 12 lists.',
                ],
            ],
            'cta' => "If you'd like a written view of what PHP your servers really run, and whether an upgrade is safe yet, I do a fixed-price [PHP patch and upgrade check](/app-security-review#php-patch-check). It's $295, written up within one working day. If you're still on PHP 8.2, the [PHP 8.2 end of life article](/articles/php-8-2-end-of-life-laravel) covers what to do first.",
        ],
        'upgrade-php-version-laravel' => [
            'title' => 'How to Upgrade PHP Version in Laravel: 8.2 to 8.4 (2026)',
            'short_title' => 'Upgrade PHP version in Laravel',
            'h1' => 'How to upgrade PHP version in Laravel',
            'description' => 'Move a Laravel app off PHP 8.2, which reached end of life on 31 December 2026. Which PHP your Laravel version supports, the steps, and how to roll back.',
            'published_at' => '2026-12-07T10:00:00+00:00',
            'updated_at' => '2027-01-01T04:30:00+00:00',
            'published' => true,
            'how_to' => [
                'name' => 'How to upgrade the PHP version of a Laravel app',
                'description' => 'Find what runs, pick a target, clear the Composer blockers and deprecations, and test on both PHP versions. Then switch staging, then production, and remove the old version once the new one runs clean.',
            ],
            'cta' => "If you'd like help with the upgrade, I do a [PHP patch and upgrade check](/app-security-review#php-patch-check). It covers what PHP your servers really run and gives you a written plan to get off 8.2. If you'd rather hand over the work, you can [hire me as a Laravel and PHP contractor](/services/laravel-php-contractor). If the app is already broken, or was built in a hurry, [app rescue](/services/app-rescue) covers the fix work.",
            'bio' => 'Chris Mellor is an AI developer with a PHP and Laravel background, working remotely through Mellor Code Ltd. His [CV](/cv) has more detail, and you can [get in touch](/contact) about an upgrade.',
        ],
    ],

];
