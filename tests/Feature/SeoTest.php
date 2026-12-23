<?php

declare(strict_types=1);

it('uses the trailing-slash homepage URL in the canonical, Open Graph, JSON-LD and sitemap', function () {
    config(['app.url' => 'https://mellor.pizza']);

    $html = $this->get('https://mellor.pizza/')->assertOk()->getContent();
    $graph = json_decode(Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR)
        ->querySelector('script[type="application/ld+json"]')->textContent, true)['@graph'];

    expect($html)
        ->toContain('<link rel="canonical" href="https://mellor.pizza/">')
        ->toContain('<meta property="og:url" content="https://mellor.pizza/">')
        ->and(collect($graph)->firstWhere('@type', 'WebSite')['url'])->toBe('https://mellor.pizza/');

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertSee('<loc>https://mellor.pizza/</loc>', escape: false)
        ->assertDontSee('<loc>https://mellor.pizza</loc>', escape: false);
});

it('gives every sitemap URL a lastmod date', function () {
    $sitemap = simplexml_load_string($this->get('/sitemap.xml')->assertOk()->getContent());

    expect(count($sitemap->url))->toBeGreaterThan(10);

    foreach ($sitemap->url as $url) {
        expect((string) $url->lastmod)->toMatch('/^\d{4}-\d{2}-\d{2}/', "{$url->loc} has no lastmod");
    }
});

it('describes Chris as an AI developer in the JSON-LD without changing the reviewer', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $graph = collect(json_decode(Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR)
        ->querySelector('script[type="application/ld+json"]')->textContent, true)['@graph']);

    expect($graph->firstWhere('@type', 'Person')['jobTitle'])->toBe('AI developer with a PHP and Laravel background')
        ->and($graph->where('@type', 'Review')->pluck('author.jobTitle'))->toContain('Managing Director');
});

it('serves llms.txt with every sitemap URL, the client names and no prices or unreleased projects', function () {
    config(['app.url' => 'https://mellor.pizza']);

    $llms = $this->get('/llms.txt')
        ->assertOk()
        ->assertHeader('Content-Type', 'text/plain; charset=utf-8')
        ->getContent();

    expect($llms)
        ->toContain('Chris Mellor is an AI developer with a PHP and Laravel background', 'PoweredByRental', 'App-Hive', '16Personalities')
        ->not->toMatch('/Kandu|Soloize|[$£€]\s?\d|\beuros?\b|day rate|hourly|&(amp|#039|quot);/i');

    foreach (simplexml_load_string($this->get('/sitemap.xml')->getContent())->url as $url) {
        expect($llms)->toContain("]({$url->loc}): ");
    }
});
