<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Process;

function aiPrototypePage(): string
{
    config(['app.url' => 'https://mellor.pizza']);

    return test()->get('https://mellor.pizza/services/ai-prototype-to-production')->assertOk()->getContent();
}

function aiPrototypeDom(string $html): Dom\HTMLDocument
{
    return Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
}

it('serves the page with the agreed title, H1, description and canonical', function () {
    $html = aiPrototypePage();
    $dom = aiPrototypeDom($html);

    expect($dom->querySelector('title')->textContent)->toBe('Turn an AI Prototype into a Production App - Chris Mellor')
        ->and($dom->querySelectorAll('h1'))->toHaveCount(1)
        ->and(mb_trim($dom->querySelector('h1')->textContent))->toBe('Turn an AI prototype into a production app')
        ->and($dom->querySelector('meta[name="description"]')->getAttribute('content'))
        ->toBe('You have a working demo from Cursor, Claude, Lovable or a similar tool. I turn it into a maintainable production app: auth, data, tests, hosting and backups.')
        ->and($dom->querySelector('link[rel="canonical"]')->getAttribute('href'))
        ->toBe('https://mellor.pizza/services/ai-prototype-to-production');
});

it('canonicalises UTM variants to the clean URL', function () {
    config(['app.url' => 'https://mellor.pizza']);

    $html = $this->get('https://mellor.pizza/services/ai-prototype-to-production?utm_source=newsletter&utm_medium=email')->assertOk()->getContent();

    expect(aiPrototypeDom($html)->querySelector('link[rel="canonical"]')->getAttribute('href'))
        ->toBe('https://mellor.pizza/services/ai-prototype-to-production');
});

it('opens with a 40 to 70 word answer under the H1', function () {
    $dom = aiPrototypeDom(aiPrototypePage());
    $answer = mb_trim($dom->querySelector('h1 ~ .lede, hgroup + .lede')->textContent);
    $faqGraph = collect(json_decode($dom->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR)['@graph'])
        ->firstWhere('@type', 'FAQPage');
    $faqText = collect($faqGraph['mainEntity'])->pluck('acceptedAnswer.text')->implode(' ');

    expect(str_word_count($answer, 0, '0123456789-'))->toBeGreaterThanOrEqual(40)->toBeLessThanOrEqual(70)
        ->and($answer)->toContain('PHP and Laravel', 'vibe-coded', 'Cursor', 'Claude', 'Lovable', 'Bolt', 'v0', 'Replit')
        ->and($faqText)->toContain('vibe-coded', 'Cursor', 'Claude', 'Lovable', 'Bolt', 'v0', 'Replit');
});

it('links out to app rescue, the security review, contracting and contact', function () {
    $paths = collect(aiPrototypeDom(aiPrototypePage())->querySelectorAll('main a'))
        ->map(fn (Dom\Element $link): string => parse_url($link->getAttribute('href'), PHP_URL_PATH) ?? '');

    expect($paths)->toContain('/services/app-rescue', '/app-security-review', '/services/laravel-php-contractor', '/contact');
});

it('says how the offer differs from app rescue', function () {
    $this->get('/services/ai-prototype-to-production')
        ->assertOk()
        ->assertSeeText('How is this different from app rescue?')
        ->assertSeeText('App rescue is for an app that\'s already live, with real users')
        ->assertSeeText('This service is for a prototype that has proved the idea but was never built to run in production.');
});

it('describes the page in JSON-LD without any offer or price', function () {
    $dom = aiPrototypeDom(aiPrototypePage());
    $graph = collect(json_decode($dom->querySelector('script[type="application/ld+json"]')->textContent, true, flags: JSON_THROW_ON_ERROR)['@graph']);
    $pageNodes = $graph->reject(fn (array $node): bool => in_array($node['@type'], ['Person', 'Organization'], true));

    expect($graph->firstWhere('@type', 'WebPage'))->toMatchArray([
        'url' => 'https://mellor.pizza/services/ai-prototype-to-production',
        'inLanguage' => 'en-GB',
    ])
        ->and($graph->firstWhere('@type', 'Service'))->toMatchArray([
            'name' => mb_trim($dom->querySelector('h1')->textContent),
            'description' => mb_trim($dom->querySelector('.lede')->textContent),
        ])
        ->and($graph->firstWhere('@type', 'FAQPage')['mainEntity'])->toHaveCount(7)
        ->and(json_encode($pageNodes))->not->toMatch('/offers|"Offer"|price|\brate\b/i');

    $headings = collect($dom->querySelectorAll('h3'))->map(fn (Dom\Element $heading): string => mb_trim($heading->textContent));
    $text = preg_replace('/\s+/', ' ', $dom->querySelector('main')->textContent);

    foreach ($graph->firstWhere('@type', 'FAQPage')['mainEntity'] as $question) {
        expect($headings)->toContain($question['name'])
            ->and($text)->toContain($question['acceptedAnswer']['text']);
    }
});

it('has no price or rate wording anywhere in the HTML', function () {
    expect(aiPrototypePage())->not->toMatch('/\$750|\$295|day rate|hourly|£|\beuros?\b/i');
});

it('lists the page in the sitemap with a lastmod and in llms.txt under Services', function () {
    config(['app.url' => 'https://mellor.pizza']);

    $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());
    $lastmods = [];

    foreach ($sitemap->url as $url) {
        $lastmods[(string) $url->loc] = (string) $url->lastmod;
    }

    expect($lastmods)->toHaveKey('https://mellor.pizza/services/ai-prototype-to-production', '2026-12-07');

    $llms = $this->get('/llms.txt')->assertOk()->getContent();

    expect(str($llms)->after('## Services')->before('## Articles')->toString())
        ->toContain('- [Turn an AI Prototype into a Production App - Chris Mellor](https://mellor.pizza/services/ai-prototype-to-production): ');
});

it('leaves the pages on content hold untouched until 17 December 2026', function () {
    $mergeBase = Process::run('git merge-base HEAD origin/main');

    if (now()->isAfter('2026-12-17') || $mergeBase->failed()) {
        $this->markTestSkipped('The content hold has ended, or there is no origin/main to compare with.');
    }

    $changed = explode("\n", mb_trim(Process::run(['git', 'diff', '--name-only', mb_trim($mergeBase->output())])->output()));

    expect(array_intersect($changed, [
        'resources/views/services/index.blade.php',
        'resources/views/services/app-rescue.blade.php',
        'resources/articles/php-8-2-end-of-life-laravel.md',
        'resources/articles/php-8-6-laravel.md',
        'resources/views/index.blade.php',
        'resources/views/components/main.blade.php',
        'resources/views/portfolio.blade.php',
        'resources/views/components/site/header.blade.php',
        'resources/views/components/site/nav-item.blade.php',
        'resources/views/components/site/nav-items.blade.php',
        'resources/views/components/layout/main.blade.php',
    ]))->toBeEmpty();
});
