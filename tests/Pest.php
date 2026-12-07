<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * @param  array<string, mixed>  $overrides  URL pattern => response
 */
function fakeEolSources(array $overrides = []): void
{
    $fixture = fn (string $name): string => file_get_contents(__DIR__.'/Fixtures/eol/'.$name);

    $defaults = [
        'endoflife.date/api/php.json' => Illuminate\Support\Facades\Http::response($fixture('endoflife-php.json')),
        'endoflife.date/api/laravel.json' => Illuminate\Support\Facades\Http::response($fixture('endoflife-laravel.json')),
        'www.php.net/releases/branches.php' => Illuminate\Support\Facades\Http::response($fixture('php-net-branches.json')),
        'raw.githubusercontent.com/laravel/docs/*' => Illuminate\Support\Facades\Http::response($fixture('laravel-docs-releases.md')),
        'packagist.org/api/security-advisories/' => Illuminate\Support\Facades\Http::response($fixture('packagist-advisories.json')),
    ];

    Illuminate\Support\Facades\Http::fake([...$overrides, ...array_diff_key($defaults, $overrides)]);
}

function eolDataset(): App\Eol\Dataset
{
    fakeEolSources();

    return app(App\Eol\EolData::class)->refresh();
}
