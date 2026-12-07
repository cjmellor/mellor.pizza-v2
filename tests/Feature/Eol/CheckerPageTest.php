<?php

declare(strict_types=1);

use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    config(['app.url' => 'https://mellor.pizza']);
    $this->travelTo('2026-12-07 09:00:00');
    fakeEolSources();
});

it('renders the tool page with its search metadata', function () {
    $html = $this->get('https://mellor.pizza/php-laravel-end-of-life-checker?php=8.2&laravel=12')->assertOk()->getContent();
    $document = Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);

    $title = $document->querySelector('title')->textContent;
    $graph = json_decode($document->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR)['@graph'];
    $app = collect($graph)->firstWhere('@type', 'WebApplication');
    $answer = mb_trim(preg_replace('/\s+/', ' ', $document->querySelector('#answer')->textContent));

    expect($title)->toBe('PHP & Laravel End of Life Checker (2026) - Chris Mellor')
        ->and(mb_strlen($title))->toBeLessThan(60)
        ->and(mb_trim($document->querySelector('h1')->textContent))->toBe('PHP end of life checker')
        ->and($document->querySelector('link[rel="canonical"]')->getAttribute('href'))->toBe('https://mellor.pizza/php-laravel-end-of-life-checker')
        ->and(str_word_count($answer, 0, '0123456789.'))->toBeBetween(40, 60)
        ->and($answer)->toContain('As of 7 December 2026, PHP 8.2 gets security fixes only, until 31 December 2026')
        ->and($app)->toMatchArray([
            'applicationCategory' => 'DeveloperApplication',
            'operatingSystem' => 'Any',
            'isAccessibleForFree' => true,
            'author' => ['@id' => 'https://mellor.pizza/#person'],
        ])
        ->and($html)->not->toContain('"offers"')
        ->and(collect($graph)->firstWhere('@type', 'FAQPage')['mainEntity'])->not->toBeEmpty();
});

it('shows a shareable result for picked versions', function () {
    $this->get('/php-laravel-end-of-life-checker?php=8.2&laravel=12')
        ->assertOk()
        ->assertSeeInOrder(['Your result', 'Security fixes only', 'PHP 8.2 gets security fixes only, until 31 December 2026. Move to PHP 8.5 before then.'])
        ->assertSee('Security support ends in 24 days')
        ->assertSee('Need a hand moving off PHP 8.2 and Laravel 12?');
});

it('keeps the help block quiet when everything is supported', function () {
    $this->get('/php-laravel-end-of-life-checker?php=8.5&laravel=13')
        ->assertOk()
        ->assertSee('Actively supported')
        ->assertDontSee('Need a hand')
        ->assertSee('Want a second opinion on your upgrade path?');
});

it('handles versions and parameters it does not know', function (string $query) {
    $this->get("/php-laravel-end-of-life-checker?{$query}")
        ->assertOk()
        ->assertSee('Your result');
})->with([
    'php=9.9&laravel=99',
    'php=<script>alert(1)</script>',
    'php[]=8.2',
    'php=&laravel=',
]);

it('escapes what visitors type into the URL', function () {
    $this->get('/php-laravel-end-of-life-checker?php=<b>x</b>')
        ->assertOk()
        ->assertDontSee('<b>x</b>', escape: false);
});

it('checks a pasted composer.lock without keeping it', function () {
    $queries = [];
    $logged = [];
    DB::listen(function ($query) use (&$queries) {
        $queries[] = $query->sql;
    });
    Event::listen(MessageLogged::class, function (MessageLogged $event) use (&$logged) {
        $logged[] = $event->message.json_encode($event->context);
    });

    $lock = file_get_contents(__DIR__.'/../../Fixtures/eol/composer-laravel-12.lock');

    $response = $this->post('/php-laravel-end-of-life-checker', ['composer' => $lock])
        ->assertOk()
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('Installed: laravel/framework v12.0.1 (Laravel 12).')
        ->assertSee('Laravel TokenGuard authentication bypass')
        ->assertSee('dev only');

    $cached = json_encode(Cache::getStore()->all());

    expect($queries)->toBe([])
        ->and(implode("\n", $logged))->not->toContain('acme/private-thing')
        ->and($cached)->not->toContain('acme/private-thing')
        ->and($cached)->not->toContain('v12.0.1')
        ->and(json_encode(session()->all()))->not->toContain('acme/private-thing')
        ->and($response->getContent())->toContain('acme/private-thing');
});

it('shows a clear error for a broken paste', function () {
    $this->post('/php-laravel-end-of-life-checker', ['composer' => '{"require":'])
        ->assertStatus(422)
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee("That isn't valid JSON.");
});

it('still shows the PHP and Laravel result when Packagist is down', function () {
    fakeEolSources(['packagist.org/api/security-advisories/' => fn () => throw new Illuminate\Http\Client\ConnectionException('timed out')]);

    $this->post('/php-laravel-end-of-life-checker', ['composer' => file_get_contents(__DIR__.'/../../Fixtures/eol/composer-laravel-12.lock')])
        ->assertOk()
        ->assertSee('The advisory check is unavailable')
        ->assertSee('Laravel 12 gets security fixes only');
});

it('throttles pasted checks', function () {
    foreach (range(1, 20) as $attempt) {
        $this->post('/php-laravel-end-of-life-checker', ['composer' => '{}']);
    }

    $this->post('/php-laravel-end-of-life-checker', ['composer' => '{}'])->assertStatus(429);
});

it('lists the checker in the sitemap and llms.txt', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>https://mellor.pizza/php-laravel-end-of-life-checker</loc>', escape: false)
        ->assertSee('<lastmod>2026-12-07</lastmod>', escape: false);

    $this->get('/llms.txt')
        ->assertOk()
        ->assertSee('(https://mellor.pizza/php-laravel-end-of-life-checker)', escape: false);
});

it('keeps the sitemap date on the content date, not today', function () {
    $this->travelTo('2027-01-15');

    $this->get('/sitemap.xml')
        ->assertSee('<lastmod>2026-12-07</lastmod>', escape: false);
});

it('serves a markdown version with the answer and the dates table', function () {
    $this->get('/php-laravel-end-of-life-checker', ['Accept' => 'text/markdown'])
        ->assertOk()
        ->assertHeader('Content-Type', 'text/markdown; charset=utf-8')
        ->assertSee('A PHP end of life checker tells you whether your PHP and Laravel versions still get security fixes.')
        ->assertSee('| PHP 8.2 | 8 December 2022 | 31 December 2024 | 31 December 2026 | Security fixes only |', escape: false)
        ->assertSee('| Laravel 13 | 17 March 2026 | Q3 2027 (expected) | 17 March 2028 | Actively supported | 8.3 to 8.5 |', escape: false)
        ->assertSee('## How this checker works and what it can\'t tell you', escape: false);
});
