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
