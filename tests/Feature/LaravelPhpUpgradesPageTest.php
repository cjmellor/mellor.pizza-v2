<?php

declare(strict_types=1);

use Dom\HTMLDocument;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    config(['app.url' => 'https://mellor.pizza']);
});

function upgradesPage(string $query = ''): HTMLDocument
{
    $html = test()->get('https://mellor.pizza/services/laravel-php-upgrades'.$query)->assertOk()->getContent();

    return HTMLDocument::createFromString($html, LIBXML_NOERROR);
}

it('serves the page with the agreed H1, title, description and canonical', function () {
    $page = upgradesPage('?utm_source=newsletter&utm_medium=email');

    expect($page->querySelectorAll('h1'))->toHaveCount(1)
        ->and(mb_trim($page->querySelector('h1')->textContent))->toBe('Laravel and PHP upgrades')
        ->and($page->title)->toBe('Laravel Upgrade Service - Chris Mellor')
        ->and($page->querySelector('meta[name="description"]')->getAttribute('content'))
        ->toBe('Bring a Laravel or PHP app up to a supported version without a risky leap. I audit first, add tests around the paths that matter, then upgrade in stages.')
        ->and($page->querySelector('link[rel="canonical"]')->getAttribute('href'))->toBe('https://mellor.pizza/services/laravel-php-upgrades');
});

it('answers first in 40 to 70 words, straight under the H1', function () {
    $answer = mb_trim(upgradesPage()->querySelector('h1')->closest('section')->querySelector('.lede')->textContent);

    expect(str_word_count($answer, 0, "'"))->toBeGreaterThanOrEqual(40)->toBeLessThanOrEqual(70)
        ->and($answer)->toStartWith('I upgrade Laravel and PHP apps');
});

it('links to the guide, checker, patch check, supporting articles, services and contact', function () {
    $links = collect(upgradesPage()->querySelectorAll('main a[href]'))
        ->map(function (Dom\Element $link): string {
            $url = parse_url($link->getAttribute('href'));

            return ($url['path'] ?? '').(isset($url['fragment']) ? "#{$url['fragment']}" : '');
        });

    expect($links)->toContain(
        '/articles/upgrade-php-version-laravel',
        '/php-laravel-end-of-life-checker',
        '/app-security-review#php-patch-check',
        '/articles/php-8-2-end-of-life-laravel',
        '/services/laravel-php-contractor',
        '/services/app-rescue',
        '/contact',
    );
});

it('describes a Service and WebPage in JSON-LD with no offer or price', function () {
    $json = upgradesPage()->querySelector('script[type="application/ld+json"]')->textContent;
    $graph = collect(json_decode($json, true, flags: JSON_THROW_ON_ERROR)['@graph']);

    $service = $graph->firstWhere('@type', 'Service');

    expect($graph->pluck('@type'))->toContain('WebPage', 'Service', 'BreadcrumbList', 'FAQPage')
        ->and($service['name'])->toBe('Laravel and PHP upgrades')
        ->and($service)->not->toHaveKey('offers')
        ->and($graph->firstWhere('@type', 'WebPage')['inLanguage'])->toBe('en-GB')
        ->and($json)->not->toMatch('/"Offer"|"price|priceSpecification/i');
});

it('has no prices or rates anywhere in the HTML', function () {
    $html = $this->get('/services/laravel-php-upgrades')->assertOk()->getContent();

    expect($html)->not->toMatch('/\$\s?\d|£|€|\beuros?\b|day rate|hourly rate|per hour|comes off the bill/i');
});

it('lists the page in the sitemap and under Services in llms.txt', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>https://mellor.pizza/services/laravel-php-upgrades</loc>', escape: false);

    $llms = $this->get('/llms.txt')->assertOk()->getContent();
    $services = mb_substr($llms, mb_strpos($llms, '## Services'));

    expect($services)->toContain('- [Laravel Upgrade Service - Chris Mellor](https://mellor.pizza/services/laravel-php-upgrades)');
});

it('is linked from its own card on the services page, between contracting and app rescue', function () {
    $html = $this->get('/services')->assertOk()->getContent();
    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    $cards = collect($page->querySelectorAll('main ul[role="list"] > li'))
        ->mapWithKeys(function (Dom\Element $card): array {
            $url = parse_url($card->querySelector('a[href]')->getAttribute('href'));

            return [mb_trim($card->querySelector('h3')->textContent) => $url['path'].(isset($url['fragment']) ? "#{$url['fragment']}" : '')];
        });

    expect($cards->all())->toBe([
        'Laravel & PHP contracting' => '/services/laravel-php-contractor',
        'Laravel and PHP upgrades' => '/services/laravel-php-upgrades',
        'App rescue' => '/services/app-rescue',
        'App security review' => '/app-security-review',
        'PHP patch and upgrade check' => '/app-security-review#php-patch-check',
    ])->and($page->querySelector('main dl')->textContent)
        ->toContain('Laravel & PHP contracting, Laravel and PHP upgrades, app rescue, app security review, PHP patch and upgrade check');
});

it('is linked from the upgrade guide FAQ, next to the patch check', function () {
    $html = $this->get('/articles/upgrade-php-version-laravel')->assertOk()->getContent();
    $page = HTMLDocument::createFromString($html, LIBXML_NOERROR);

    $question = collect($page->querySelectorAll('h3'))
        ->first(fn (Dom\Element $heading): bool => mb_trim($heading->textContent) === 'Can you do the upgrade for me?');
    $links = collect($question->nextElementSibling->querySelectorAll('a'))
        ->map(fn (Dom\Element $link): string => $link->getAttribute('href'));

    expect($links->all())->toBe(['/app-security-review#php-patch-check', '/services/laravel-php-upgrades'])
        ->and($page->querySelectorAll('main a[href="/services/laravel-php-contractor"]'))->toHaveCount(2);
});

it('leaves the pages on content hold untouched', function () {
    $base = Process::run(['git', 'merge-base', 'HEAD', 'origin/main']);

    if ($base->failed()) {
        $this->markTestSkipped('Needs a git checkout with origin/main.');
    }

    $changed = Process::run(['git', 'diff', '--name-only', mb_trim($base->output()), '--',
        'resources/views/services/index.blade.php',
        'resources/views/services/app-rescue.blade.php',
        'resources/articles/php-8-2-end-of-life-laravel.md',
        'resources/articles/php-8-6-laravel.md',
        'resources/views/articles/show.blade.php',
        'config/articles.php',
        'resources/views/index.blade.php',
        'resources/views/components/main.blade.php',
        'resources/views/portfolio.blade.php',
        'resources/views/components/layout/main.blade.php',
        'resources/views/components/site',
    ])->throw()->output();

    expect(mb_trim($changed))->toBe('');
})->skip(fn (): bool => now()->isAfter('2026-12-17'), 'The content hold ended on 17 December 2026.');
