<?php

declare(strict_types=1);

use App\Eol\Advisories;
use App\Eol\EolData;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

it('refreshes and caches the support data', function () {
    $dataset = eolDataset();

    expect($dataset->fromSnapshot)->toBeFalse()
        ->and(array_map(fn ($cycle) => $cycle->version, $dataset->php))->toBe(['8.6', '8.5', '8.4', '8.3', '8.2', '8.1', '8.0', '7.4'])
        ->and(array_map(fn ($cycle) => $cycle->version, $dataset->laravel))->toBe(['13', '12', '11', '10', '9', '8'])
        ->and(Cache::get(EolData::CACHE_KEY))->toBeArray();
});

it('serves the cached copy when the sources are down', function () {
    $this->travelTo('2026-12-01');
    eolDataset();
    $this->travelTo('2026-12-07');

    Http::fake(['*' => Http::response('', 500)]);

    $dataset = app(EolData::class)->current();

    expect($dataset->fromSnapshot)->toBeFalse()
        ->and($dataset->checkedAt->toDateString())->toBe('2026-12-01');
});

it('falls back to the saved snapshot and says so on the page', function () {
    Http::fake(['*' => Http::response('', 503)]);

    expect(app(EolData::class)->current()->fromSnapshot)->toBeTrue();

    $this->get('/php-laravel-end-of-life-checker')
        ->assertOk()
        ->assertSee('Using saved data from')
        ->assertSee('PHP 8.2');
});

it('prefers php.net when it disagrees with endoflife.date', function () {
    Log::spy();
    $branches = json_decode(file_get_contents(__DIR__.'/../../Fixtures/eol/php-net-branches.json'), true);
    $branches = array_map(fn (array $branch) => $branch['branch'] === '8.2' ? [...$branch, 'security_support_end' => '2027-01-31T00:00:00+00:00'] : $branch, $branches);

    fakeEolSources(['www.php.net/releases/branches.php' => Http::response($branches)]);

    $dataset = app(EolData::class)->refresh();

    expect($dataset->php('8.2')->securityEnd->toDateString())->toBe('2027-01-31');
    Log::shouldHaveReceived('warning')->withArgs(fn (string $message) => str_contains($message, 'disagree on PHP 8.2'))->once();
});

it('keeps the snapshot in step with the data shape', function () {
    $snapshot = app(EolData::class)->snapshot();

    expect($snapshot->php)->not->toBeEmpty()
        ->and($snapshot->laravel)->not->toBeEmpty()
        ->and($snapshot->laravel('13')?->phpMin)->toBe('8.3');
});

it('only reports advisories that affect the installed version, most severe first', function () {
    fakeEolSources();

    $result = app(Advisories::class)->check([
        ['name' => 'laravel/framework', 'version' => 'v12.0.1', 'dev' => false],
        ['name' => 'guzzlehttp/guzzle', 'version' => '7.15.2', 'dev' => false],
    ]);

    expect($result['available'])->toBeTrue()
        ->and($result['checked'])->toBe(2)
        ->and(array_column($result['findings'], 'severity'))->toBe(['critical', 'high', 'medium', 'low'])
        ->and($result['findings'][0]['fixed_in'])->toBe('12.68.0')
        ->and($result['findings'][0]['link'])->toStartWith('https://');
});

it('reports nothing for patched versions', function () {
    fakeEolSources();

    $result = app(Advisories::class)->check([
        ['name' => 'laravel/framework', 'version' => '13.45.0', 'dev' => false],
    ]);

    expect($result['available'])->toBeTrue()->and($result['findings'])->toBe([]);
});

it('sends packages to Packagist in batches of 100', function () {
    $batches = [];
    Http::fake(function (Request $request) use (&$batches) {
        $batches[] = mb_substr_count($request->body(), 'packages');

        return Http::response(['advisories' => []]);
    });

    $packages = array_map(fn (int $i) => ['name' => "acme/package-{$i}", 'version' => '1.0.0', 'dev' => false], range(1, 250));
    $result = app(Advisories::class)->check($packages);

    expect($batches)->toBe([100, 100, 50])
        ->and($result['available'])->toBeTrue()
        ->and($result['findings'])->toBe([]);
});

it('skips dev branches instead of guessing', function () {
    fakeEolSources();

    $result = app(Advisories::class)->check([['name' => 'laravel/framework', 'version' => 'dev-main', 'dev' => false]]);

    expect($result['skipped'])->toBe(['laravel/framework'])->and($result['checked'])->toBe(0);
});

it('retries once, then says the check is unavailable', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;

        throw new ConnectionException('timed out');
    });

    $result = app(Advisories::class)->check([['name' => 'laravel/framework', 'version' => '12.0.1', 'dev' => false]]);

    expect($result['available'])->toBeFalse()
        ->and($attempts)->toBe(2);
});
