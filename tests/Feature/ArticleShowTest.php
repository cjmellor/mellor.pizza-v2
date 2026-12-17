<?php

declare(strict_types=1);

it('opens the PHP 8.2 article with the latest release and the PHP patch check', function () {
    $this->get('/articles/php-8-2-end-of-life-laravel')
        ->assertOk()
        ->assertSeeInOrder([
            'the latest PHP 8.2 release is',
            'PHP 8.2.37</a>, released on 17 December 2026.',
            'href="/app-security-review#php-patch-check"',
            'What was released on 17 December 2026?',
            'What was released on 19 November 2026?',
        ], escape: false);
});

it('opens the PHP 8.6 article with the Laravel support answer', function () {
    $this->get('/articles/php-8-6-laravel')
        ->assertOk()
        ->assertSeeInOrder([
            'No Laravel version supports PHP 8.6 yet.',
            'Is PHP 8.6 out, and does Laravel support it yet?',
        ], escape: false);
});

it('opens the PHP upgrade guide with the compatibility table first and a HowTo that matches its steps', function () {
    $html = $this->get('/articles/upgrade-php-version-laravel')
        ->assertOk()
        ->assertSee('<title>How to Upgrade PHP Version in Laravel: 8.2 to 8.4 (2026)</title>', escape: false)
        ->assertSeeInOrder([
            'How to upgrade PHP version in Laravel</h1>',
            'Which PHP versions does each Laravel version support?',
            'Which PHP version should I upgrade my Laravel app to?',
            'Chris Mellor is an AI developer with a PHP and Laravel background',
        ], escape: false)
        ->assertDontSee('$295')
        ->getContent();

    $page = Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
    $graph = json_decode($page->querySelector('script[type="application/ld+json"]')->textContent, true)['@graph'];
    $steps = collect($graph)->firstWhere('@type', 'HowTo')['step'];
    $headings = collect($page->querySelectorAll('h3'))
        ->map(fn ($heading) => $heading->textContent)
        ->filter(fn ($text) => preg_match('/^\d+\. /', $text))
        ->values();

    expect($steps)->toHaveCount(8)
        ->and(collect($steps)->map(fn ($step) => "{$step['position']}. {$step['name']}")->all())->toBe($headings->all())
        ->and($steps[2]['text'])->toBe('Ask Composer which installed packages block the target PHP version.');
});

it('links the PHP 8.6 article to the contracting page', function () {
    $this->get('/articles/php-8-6-laravel')
        ->assertOk()
        ->assertSee('href="/services/laravel-php-contractor"', escape: false);
});
