<?php

declare(strict_types=1);

namespace App\Eol;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

final class Assessment
{
    private const int SOON_DAYS = 90;

    /** @var list<string> */
    public array $notes = [];

    /** @var list<string> */
    public array $errors = [];

    public function __construct(
        public readonly Dataset $data,
        public readonly CarbonImmutable $today,
        public ?Cycle $php = null,
        public ?Cycle $laravel = null,
    ) {}

    public static function forVersions(Dataset $data, CarbonImmutable $today, ?string $php, ?string $laravel): self
    {
        $assessment = new self($data, $today);

        if (filled($php)) {
            $assessment->php = $data->php(Versions::phpMinor($php));

            if ($assessment->php === null) {
                $assessment->errors[] = 'This checker doesn\'t recognise PHP version "'.Str::limit($php, 20).'". Pick a version from the list.';
            }
        }

        if (filled($laravel)) {
            $assessment->laravel = $data->laravel(Versions::laravelMajor($laravel));

            if ($assessment->laravel === null) {
                $assessment->errors[] = 'This checker doesn\'t recognise Laravel version "'.Str::limit($laravel, 20).'". Pick a version from the list.';
            }
        }

        return $assessment;
    }

    public static function forComposer(Dataset $data, CarbonImmutable $today, ComposerScan $scan): self
    {
        $assessment = new self($data, $today);
        $assessment->readPhp($scan);
        $assessment->readLaravel($scan);

        return $assessment;
    }

    public function hasResult(): bool
    {
        return $this->php !== null || $this->laravel !== null;
    }

    public function phpTarget(): ?Cycle
    {
        $allowed = array_values(array_filter($this->data->php, fn (Cycle $cycle): bool => $this->laravel === null || $this->laravel->supportsPhp($cycle->version)));
        $active = array_values(array_filter($allowed, fn (Cycle $cycle): bool => $cycle->status($this->today) === Status::Active));
        $supported = array_values(array_filter($allowed, fn (Cycle $cycle): bool => $cycle->status($this->today) !== Status::EndOfLife));

        return $active[0] ?? $supported[0] ?? null;
    }

    public function phpRecommendation(): string
    {
        $target = $this->phpTarget();
        $laravel = $this->laravel?->name();

        if ($target === null) {
            return "No PHP version that {$laravel} supports still gets security fixes. Upgrade Laravel first.";
        }

        $reason = $target->status($this->today) === Status::Active
            ? 'the newest version with active support'
            : 'the newest version that still gets security fixes';

        $text = $target === $this->php
            ? "You're on {$target->name()}, {$reason}".($laravel ? " that {$laravel} supports." : '.')
            : "{$target->name()}, {$reason}".($laravel ? " that {$laravel} supports." : '.');

        return $laravel === null && $target !== $this->php
            ? "{$text} If the app uses a framework, check that it supports {$target->name()} first."
            : $text;
    }

    public function laravelTarget(): Cycle
    {
        return $this->data->laravel[0];
    }

    public function laravelRecommendation(): string
    {
        $target = $this->laravelTarget();

        if ($this->laravel === null || $this->laravel === $target) {
            return "You're on {$target->name()}, the newest major version.";
        }

        $steps = array_reverse(array_map(
            fn (Cycle $cycle): string => $cycle->version,
            array_filter($this->data->laravel, fn (Cycle $cycle): bool => (int) $cycle->version > (int) $this->laravel->version),
        ));
        $path = count($steps) > 1 ? ': '.implode(', ', array_slice($steps, 0, -1)).', then '.end($steps) : '';

        return "{$target->name()}, the newest major version. Upgrade one major version at a time{$path}."
            .($target->phpMin ? " {$target->name()} needs PHP {$target->phpMin} or newer." : '');
    }

    public function verdict(Cycle $cycle): string
    {
        $target = $cycle->product === 'php' ? $this->phpTarget() : $this->laravelTarget();
        $move = $target && $target !== $cycle && version_compare($target->version, $cycle->version, '>') ? $target->name() : null;

        return match ($cycle->status($this->today)) {
            Status::Active => "{$cycle->name()} gets bug and security fixes until {$cycle->activeEndText()}, then security fixes only until ".Cycle::date($cycle->securityEnd).'.',
            Status::SecurityOnly => "{$cycle->name()} gets security fixes only, until ".Cycle::date($cycle->securityEnd).'. '
                .($move ? "Move to {$move} before then." : 'Plan your next upgrade before then.'),
            Status::EndOfLife => "{$cycle->name()} stopped getting security fixes on ".Cycle::date($cycle->securityEnd).'. '
                .($move ? "Move to {$move} as soon as you can." : 'Upgrade as soon as you can.'),
        };
    }

    public function compatibilityWarning(): ?string
    {
        if ($this->php === null || $this->laravel?->phpRange() === null || $this->laravel->supportsPhp($this->php->version)) {
            return null;
        }

        return "{$this->laravel->name()} supports PHP {$this->laravel->phpRange()}. {$this->php->name()} is outside that range, so this pairing isn't supported.";
    }

    public function needsHelp(bool $hasAdvisories = false): bool
    {
        if ($hasAdvisories || $this->compatibilityWarning() !== null) {
            return true;
        }

        foreach (array_filter([$this->php, $this->laravel]) as $cycle) {
            $status = $cycle->status($this->today);

            if ($status === Status::EndOfLife || ($status === Status::SecurityOnly && $cycle->daysToSecurityEnd($this->today) < self::SOON_DAYS)) {
                return true;
            }
        }

        return false;
    }

    private function readPhp(ComposerScan $scan): void
    {
        $file = $scan->fileName();

        if ($scan->phpPlatform !== null) {
            $minor = Versions::phpMinor($scan->phpPlatform);
            $this->php = $this->data->php($minor);
            $setting = $scan->type === 'lock' ? "The lock file's platform-overrides" : 'config.platform in composer.json';

            $this->notes[] = $this->php
                ? "{$setting} sets PHP {$scan->phpPlatform}, so Composer resolved packages as if the server runs {$this->php->name()}. The result uses {$this->php->name()}."
                : "{$setting} sets PHP {$scan->phpPlatform}, which this checker doesn't recognise.";
        }

        if ($scan->phpConstraint !== null) {
            $where = $scan->type === 'lock' ? "The lock file's PHP requirement" : 'The PHP requirement in composer.json';
            $this->readConstraint('php', $scan->phpConstraint, $where);
        } elseif ($scan->phpPlatform === null) {
            $this->notes[] = "No PHP requirement found in this {$file}.";
        }

        if ($scan->type === 'lock') {
            $this->notes[] = 'A composer.lock records what Composer installed, not the PHP your server runs. Run php -v on the server to check.';
        }
    }

    private function readLaravel(ComposerScan $scan): void
    {
        if ($scan->laravelInstalled !== null) {
            $major = Versions::laravelMajor(preg_replace('/^dev-/', '', $scan->laravelInstalled));
            $this->laravel = $this->data->laravel($major);

            $this->notes[] = match (true) {
                $this->laravel !== null => "Installed: laravel/framework {$scan->laravelInstalled} ({$this->laravel->name()}).",
                Versions::isDev($scan->laravelInstalled) => "laravel/framework is installed from a development branch ({$scan->laravelInstalled}), so its version is unknown.",
                default => "Installed: laravel/framework {$scan->laravelInstalled}, which this checker doesn't recognise.",
            };

            return;
        }

        if ($scan->laravelConstraint !== null) {
            $this->readConstraint('laravel', $scan->laravelConstraint, 'The Laravel requirement in composer.json');

            return;
        }

        $this->notes[] = "laravel/framework isn't in this {$scan->fileName()}, so there's no Laravel result.";
    }

    private function readConstraint(string $product, string $input, string $where): void
    {
        $cycles = $product === 'php' ? $this->data->php : $this->data->laravel;
        $label = $product === 'php' ? 'PHP' : 'Laravel';
        $constraint = Versions::constraint($input);
        $allowed = $constraint ? Versions::allowedBy($constraint, $cycles) : [];

        if ($constraint === null) {
            $this->notes[] = "{$where} is \"{$input}\", which this checker can't read.";

            return;
        }

        if ($allowed === []) {
            $this->notes[] = "{$where} is \"{$input}\", which doesn't allow any {$label} version from ".end($cycles)->version.' up.';

            return;
        }

        $oldest = end($allowed);
        $range = $oldest === $allowed[0] ? "{$label} {$oldest->version}" : "{$label} {$oldest->version} to {$allowed[0]->version}";
        $this->notes[] = "{$where} is \"{$input}\", which allows {$range}. That's a constraint, not the version you run.";

        $endOfLife = array_map(fn (Cycle $cycle): string => $cycle->version, array_filter($allowed, fn (Cycle $cycle): bool => $cycle->status($this->today) === Status::EndOfLife));

        if ($endOfLife !== []) {
            $this->notes[] = "It still allows {$label} ".Str::of(implode(', ', array_reverse($endOfLife)))->replaceLast(', ', ' and ').', which '.(count($endOfLife) > 1 ? 'are' : 'is').' end of life.';
        }

        if ($product === 'php' && $this->php === null) {
            $this->php = $oldest;
        } elseif ($product === 'laravel' && $this->laravel === null) {
            $this->laravel = $oldest;
        } else {
            return;
        }

        $this->notes[] = "The result uses the oldest version it allows, {$oldest->name()}.";
    }
}
