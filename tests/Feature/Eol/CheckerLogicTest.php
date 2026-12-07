<?php

declare(strict_types=1);

use App\Eol\Assessment;
use App\Eol\ComposerScan;
use App\Eol\InvalidComposerFile;
use App\Eol\Status;
use App\Eol\Versions;
use Carbon\Carbon;
use Carbon\CarbonImmutable;

afterEach(fn () => Carbon::setTestNow());

function day(string $date): CarbonImmutable
{
    return CarbonImmutable::parse($date, 'UTC');
}

it('reads PHP and Laravel versions', function (?string $input, ?string $php, ?string $laravel) {
    expect(Versions::phpMinor($input))->toBe($php)
        ->and(Versions::laravelMajor($input))->toBe($laravel);
})->with([
    ['8.2', '8.2', '8'],
    ['8.2.36', '8.2', '8'],
    ['v12.3.0', '12.3', '12'],
    ['12', null, '12'],
    ['12.x', null, '12'],
    ['8.2.*', '8.2', '8'],
    ['not a version', null, null],
    ['', null, null],
]);

it('lists the PHP versions a constraint allows', function (string $constraint, array $expected) {
    $allowed = Versions::allowedBy(Versions::constraint($constraint), eolDataset()->php);

    expect(array_map(fn ($cycle) => $cycle->version, $allowed))->toBe($expected);
})->with([
    ['^8.2|^8.3', ['8.6', '8.5', '8.4', '8.3', '8.2']],
    ['~8.1.0', ['8.1']],
    ['>=8.1', ['8.6', '8.5', '8.4', '8.3', '8.2', '8.1']],
    ['8.2.*', ['8.2']],
    ['^7.4 || ^8.0', ['8.6', '8.5', '8.4', '8.3', '8.2', '8.1', '8.0', '7.4']],
]);

it('rejects unreadable constraints', function () {
    expect(Versions::constraint('banana'))->toBeNull()
        ->and(Versions::constraint(''))->toBeNull();
});

it('reports versions it does not know instead of guessing', function () {
    $assessment = Assessment::forVersions(eolDataset(), day('2026-12-07'), '9.0', '99');

    expect($assessment->hasResult())->toBeFalse()
        ->and($assessment->errors)->toHaveCount(2)
        ->and($assessment->errors[0])->toContain('doesn\'t recognise PHP version "9.0"');
});

it('moves PHP 8.2 to end of life after 31 December 2026', function (string $today, Status $status, string $days) {
    $php = eolDataset()->php('8.2');

    expect($php->status(day($today)))->toBe($status)
        ->and($php->daysText(day($today)))->toBe($days);
})->with([
    ['2026-12-07', Status::SecurityOnly, 'Security support ends in 24 days'],
    ['2026-12-30', Status::SecurityOnly, 'Security support ends in 1 day'],
    ['2026-12-31', Status::SecurityOnly, 'Security support ends today'],
    ['2027-01-01', Status::EndOfLife, 'Reached end of life 1 day ago'],
    ['2027-12-07', Status::EndOfLife, 'Reached end of life 341 days ago'],
]);

it('works out each status from the dates', function (string $product, string $version, Status $status) {
    $data = eolDataset();
    $cycle = $product === 'php' ? $data->php($version) : $data->laravel($version);

    expect($cycle->status(day('2026-12-07')))->toBe($status);
})->with([
    ['php', '8.6', Status::Active],
    ['php', '8.4', Status::Active],
    ['php', '8.3', Status::SecurityOnly],
    ['php', '8.1', Status::EndOfLife],
    ['php', '7.4', Status::EndOfLife],
    ['laravel', '13', Status::Active],
    ['laravel', '12', Status::SecurityOnly],
    ['laravel', '11', Status::EndOfLife],
]);

it('takes Laravel dates from the docs and keeps quarter dates as quarters', function () {
    $laravel = eolDataset()->laravel('13');

    expect($laravel->activeEndText())->toBe('Q3 2027 (expected)')
        ->and($laravel->phpRange())->toBe('8.3 to 8.5')
        ->and($laravel->securityEnd->toDateString())->toBe('2028-03-17');
});

it('recommends a PHP version that the Laravel version supports', function (?string $php, ?string $laravel, string $today, ?string $target) {
    $assessment = Assessment::forVersions(eolDataset(), day($today), $php, $laravel);

    expect($assessment->phpTarget()?->version)->toBe($target);
})->with([
    'Laravel 12 never gets 8.6' => ['8.2', '12', '2026-12-07', '8.5'],
    'Laravel 13 never gets 8.2' => ['8.2', '13', '2026-12-07', '8.5'],
    'PHP only' => ['8.2', null, '2026-12-07', '8.6'],
    'Laravel only' => [null, '12', '2026-12-07', '8.5'],
    'Laravel 11 gets 8.4 while it is active' => [null, '11', '2026-12-07', '8.4'],
    'Laravel 11 falls back to security-only 8.4' => [null, '11', '2027-01-01', '8.4'],
    'Laravel 8 has no supported PHP left' => ['7.4', '8', '2026-12-07', null],
]);

it('writes verdicts and upgrade advice', function () {
    $assessment = Assessment::forVersions(eolDataset(), day('2026-12-07'), '8.2', '11');

    expect($assessment->verdict($assessment->php))->toBe('PHP 8.2 gets security fixes only, until 31 December 2026. Move to PHP 8.4 before then.')
        ->and($assessment->verdict($assessment->laravel))->toBe('Laravel 11 stopped getting security fixes on 12 March 2026. Move to Laravel 13 as soon as you can.')
        ->and($assessment->laravelRecommendation())->toBe('Laravel 13, the newest major version. Upgrade one major version at a time: 12, then 13. Laravel 13 needs PHP 8.3 or newer.')
        ->and($assessment->needsHelp())->toBeTrue();
});

it('warns when PHP and Laravel versions do not match', function () {
    $assessment = Assessment::forVersions(eolDataset(), day('2026-12-07'), '8.2', '13');

    expect($assessment->compatibilityWarning())->toBe("Laravel 13 supports PHP 8.3 to 8.5. PHP 8.2 is outside that range, so this pairing isn't supported.")
        ->and(Assessment::forVersions(eolDataset(), day('2026-12-07'), '8.4', '13')->compatibilityWarning())->toBeNull();
});

it('only asks for help when something needs attention', function () {
    $fine = Assessment::forVersions(eolDataset(), day('2026-12-07'), '8.5', '13');
    $farOff = Assessment::forVersions(eolDataset(), day('2026-12-07'), '8.3', null);

    expect($fine->needsHelp())->toBeFalse()
        ->and($farOff->needsHelp())->toBeFalse()
        ->and($fine->needsHelp(hasAdvisories: true))->toBeTrue();
});

it('reads constraints from a composer.json', function () {
    $scan = ComposerScan::parse(json_encode([
        'name' => 'acme/app',
        'require' => ['php' => '^8.1|^8.2', 'laravel/framework' => '^11.0'],
    ]));
    $assessment = Assessment::forComposer(eolDataset(), day('2026-12-07'), $scan);

    expect($scan->type)->toBe('json')
        ->and($assessment->php->version)->toBe('8.1')
        ->and($assessment->laravel->version)->toBe('11')
        ->and($assessment->notes)->toContain('The PHP requirement in composer.json is "^8.1|^8.2", which allows PHP 8.1 to 8.6. That\'s a constraint, not the version you run.')
        ->and($assessment->notes)->toContain('It still allows PHP 8.1, which is end of life.');
});

it('prefers config.platform.php in a composer.json', function () {
    $scan = ComposerScan::parse(json_encode([
        'require' => ['php' => '>=8.1'],
        'config' => ['platform' => ['php' => '8.3.0']],
    ]));
    $assessment = Assessment::forComposer(eolDataset(), day('2026-12-07'), $scan);

    expect($assessment->php->version)->toBe('8.3')
        ->and($assessment->laravel)->toBeNull()
        ->and($assessment->notes)->toContain("laravel/framework isn't in this composer.json, so there's no Laravel result.");
});

it('reads installed versions from a composer.lock', function () {
    $scan = ComposerScan::parse(file_get_contents(__DIR__.'/../../Fixtures/eol/composer-laravel-12.lock'));
    $assessment = Assessment::forComposer(eolDataset(), day('2026-12-07'), $scan);

    expect($scan->type)->toBe('lock')
        ->and($scan->laravelInstalled)->toBe('v12.0.1')
        ->and($scan->phpConstraint)->toBe('^8.2')
        ->and($scan->phpPlatform)->toBe('8.2.20')
        ->and(collect($scan->packages)->firstWhere('name', 'phpunit/phpunit')['dev'])->toBeTrue()
        ->and(collect($scan->packages)->firstWhere('name', 'laravel/framework')['dev'])->toBeFalse()
        ->and($assessment->php->version)->toBe('8.2')
        ->and($assessment->laravel->version)->toBe('12')
        ->and(implode(' ', $assessment->notes))->toContain('not the PHP your server runs');
});

it('says what a lock file is missing', function () {
    $scan = ComposerScan::parse(json_encode(['content-hash' => 'x', 'packages' => [['name' => 'monolog/monolog', 'version' => '3.0.0']]]));
    $assessment = Assessment::forComposer(eolDataset(), day('2026-12-07'), $scan);

    expect($assessment->hasResult())->toBeFalse()
        ->and($assessment->notes)->toContain('No PHP requirement found in this composer.lock.')
        ->and($assessment->notes)->toContain("laravel/framework isn't in this composer.lock, so there's no Laravel result.");
});

it('rejects files it cannot use', function (string $contents, string $message) {
    expect(fn () => ComposerScan::parse($contents))->toThrow(InvalidComposerFile::class, $message);
})->with([
    'invalid JSON' => ['{"require": ', "That isn't valid JSON."],
    'a JSON list' => ['[1, 2, 3]', "That doesn't look like a composer.lock or composer.json file."],
    'unrelated JSON' => ['{"hello": "world"}', "That doesn't look like a composer.lock or composer.json file."],
    'over 2 MB' => [str_repeat(' ', ComposerScan::MAX_BYTES + 1), 'That file is over 2 MB.'],
    'too many packages' => [json_encode(['packages' => array_map(fn (int $i) => ['name' => "acme/p{$i}", 'version' => '1.0.0'], range(1, 1501))]), 'That lock file lists 1,501 packages.'],
]);
