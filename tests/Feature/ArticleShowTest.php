<?php

declare(strict_types=1);

it('opens the PHP 8.2 article with the latest release and the PHP patch check', function () {
    $this->get('/articles/php-8-2-end-of-life-laravel')
        ->assertOk()
        ->assertSeeInOrder([
            'the latest PHP 8.2 release is',
            'PHP 8.2.36</a>, released on 19 November 2026.',
            'href="/app-security-review#php-patch-check"',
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

it('links the PHP 8.6 article to the contracting page', function () {
    $this->get('/articles/php-8-6-laravel')
        ->assertOk()
        ->assertSee('href="/services/laravel-php-contractor"', escape: false);
});
