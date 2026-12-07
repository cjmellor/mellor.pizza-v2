<?php

declare(strict_types=1);

namespace App\Eol;

use Carbon\CarbonImmutable;

final readonly class Summary
{
    public function __construct(
        public Dataset $data,
        public CarbonImmutable $today,
    ) {}

    /**
     * @param  list<Cycle>  $cycles
     */
    public static function versions(array $cycles): string
    {
        $versions = array_reverse(array_map(fn (Cycle $cycle): string => $cycle->version, $cycles));
        $last = array_pop($versions);

        return $versions === [] ? (string) $last : implode(', ', $versions)." and {$last}";
    }

    /**
     * @return list<Cycle>
     */
    public function supported(string $product): array
    {
        return array_values(array_filter(
            $product === 'php' ? $this->data->php : $this->data->laravel,
            fn (Cycle $cycle): bool => $cycle->status($this->today) !== Status::EndOfLife,
        ));
    }

    /**
     * @return list<Cycle>
     */
    public function withStatus(string $product, Status $status): array
    {
        return array_values(array_filter(
            $product === 'php' ? $this->data->php : $this->data->laravel,
            fn (Cycle $cycle): bool => $cycle->status($this->today) === $status,
        ));
    }

    public function answer(): string
    {
        $php = $this->oldestSupported('php');
        $laravel = $this->oldestSupported('laravel');
        $newestEol = $this->withStatus('php', Status::EndOfLife)[0] ?? null;

        return implode(' ', array_filter([
            'A PHP end of life checker tells you whether your PHP and Laravel versions still get security fixes.',
            'As of '.Cycle::date($this->today).', '
                .($php ? $this->supportClause($php) : 'no PHP version gets security fixes')
                .($newestEol ? ", and {$newestEol->name()} and older are end of life." : '.'),
            $laravel ? ucfirst($this->supportClause($laravel)).'.' : null,
        ]));
    }

    /**
     * @return list<string>
     */
    public function takeaways(): array
    {
        $php = $this->supported('php');
        $laravel = $this->supported('laravel');
        $nextToSecurityOnly = collect($this->withStatus('php', Status::Active))->sortBy(fn (Cycle $cycle): string => $cycle->activeEnd->toDateString())->first();
        $newestLaravel = $this->data->laravel[0];

        return array_values(array_filter([
            $php ? $this->countdown(end($php)) : null,
            $php ? count($php).' PHP versions get security fixes today: '.$this->range($php).'.' : null,
            $nextToSecurityOnly
                ? "{$nextToSecurityOnly->name()} active support ends in ".Cycle::days(max(0, (int) round($this->today->diffInDays($nextToSecurityOnly->activeEnd)))).', on '.$nextToSecurityOnly->activeEndText().'. After that it gets security fixes only.'
                : null,
            $laravel ? $this->countdown(end($laravel)) : null,
            $newestLaravel->phpMin ? "{$newestLaravel->name()} needs PHP {$newestLaravel->phpMin} or newer, and Laravel lists PHP {$newestLaravel->phpRange()} as supported." : null,
        ]));
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    public function faqs(): array
    {
        $php82 = $this->data->php('8.2');
        $php83 = $this->data->php('8.3');
        $laravel = $this->data->laravel[0];

        return array_values(array_filter([
            $php82 ? [
                'question' => 'When does PHP 8.2 reach end of life?',
                'answer' => $php82->status($this->today) === Status::EndOfLife
                    ? 'PHP 8.2 reached end of life on '.Cycle::date($php82->securityEnd).'. The PHP project no longer releases fixes for it, security fixes included.'
                    : 'PHP 8.2 reaches end of life on '.Cycle::date($php82->securityEnd).', '.($php82->daysToSecurityEnd($this->today) === 0 ? 'today' : 'in '.Cycle::days($php82->daysToSecurityEnd($this->today))).'. After that, the PHP project releases no more fixes for it, security fixes included.',
            ] : null,
            $php83 ? [
                'question' => 'Is PHP 8.3 still supported?',
                'answer' => match ($php83->status($this->today)) {
                    Status::Active => 'Yes. PHP 8.3 gets bug and security fixes until '.Cycle::date($php83->activeEnd).', then security fixes only until '.Cycle::date($php83->securityEnd).'.',
                    Status::SecurityOnly => 'Yes, for security fixes only. PHP 8.3 gets security fixes until '.Cycle::date($php83->securityEnd).'. Its bug fixes ended on '.Cycle::date($php83->activeEnd).'.',
                    Status::EndOfLife => 'No. PHP 8.3 reached end of life on '.Cycle::date($php83->securityEnd).' and gets no more fixes.',
                },
            ] : null,
            [
                'question' => 'How long is each Laravel version supported?',
                'answer' => 'Laravel gives each major version 18 months of bug fixes and 2 years of security fixes. '
                    ."{$laravel->name()} came out on ".Cycle::date($laravel->releaseDate).' and gets security fixes until '.Cycle::date($laravel->securityEnd).'.',
            ],
            $this->laravel13Answer(),
            [
                'question' => 'Does Ubuntu or Debian patching change this?',
                'answer' => 'It can. Linux distributions such as Debian, Ubuntu and Red Hat sometimes backport security fixes into a PHP version after the PHP project stops supporting it. Check with your host or distribution, and don\'t treat this checker as proof either way.',
            ],
            [
                'question' => 'Does this tool store my composer.lock?',
                'answer' => 'No. The file is processed in memory, the result is sent back, and the file is thrown away. Only the package names go to Packagist, a public API, to look up advisories.',
            ],
        ]));
    }

    public function oldestSupported(string $product): ?Cycle
    {
        $supported = $this->supported($product);

        return $supported === [] ? null : end($supported);
    }

    /**
     * @param  list<Cycle>  $cycles
     */
    public function range(array $cycles): string
    {
        $oldest = end($cycles);

        return $oldest === $cycles[0] ? $oldest->version : "{$oldest->version} to {$cycles[0]->version}";
    }

    /**
     * @return array{question: string, answer: string}|null
     */
    private function laravel13Answer(): ?array
    {
        $laravel = $this->data->laravel('13');
        $php = $this->data->php('8.2');

        if ($laravel === null || $php === null || $laravel->phpRange() === null) {
            return null;
        }

        return [
            'question' => 'Can I run Laravel 13 on PHP 8.2?',
            'answer' => $laravel->supportsPhp('8.2')
                ? "Yes. Laravel lists PHP {$laravel->phpRange()} as supported for Laravel 13."
                : "No. Laravel 13 needs PHP {$laravel->phpMin} or newer, and Laravel lists PHP {$laravel->phpRange()} as supported. Upgrade PHP first, then Laravel.",
        ];
    }

    private function supportClause(Cycle $cycle): string
    {
        return $cycle->status($this->today) === Status::SecurityOnly
            ? "{$cycle->name()} gets security fixes only, until ".Cycle::date($cycle->securityEnd)
            : "{$cycle->name()} gets bug and security fixes until {$cycle->activeEndText()}";
    }

    private function countdown(Cycle $cycle): string
    {
        $days = $cycle->daysToSecurityEnd($this->today);

        return "{$cycle->name()} security support ends ".($days === 0 ? 'today' : 'in '.Cycle::days($days)).', on '.Cycle::date($cycle->securityEnd).'.';
    }
}
