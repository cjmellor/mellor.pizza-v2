<?php

declare(strict_types=1);

namespace App\Eol;

use Carbon\CarbonImmutable;

final readonly class Dataset
{
    /**
     * @param  list<Cycle>  $php  newest first
     * @param  list<Cycle>  $laravel  newest first
     */
    public function __construct(
        public array $php,
        public array $laravel,
        public CarbonImmutable $checkedAt,
        public CarbonImmutable $datesChangedAt,
        public bool $fromSnapshot = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data, bool $fromSnapshot = false): self
    {
        return new self(
            php: array_map(Cycle::fromArray(...), $data['php']),
            laravel: array_map(Cycle::fromArray(...), $data['laravel']),
            checkedAt: CarbonImmutable::parse($data['checked_at'], 'UTC'),
            datesChangedAt: CarbonImmutable::parse($data['dates_changed_at'], 'UTC'),
            fromSnapshot: $fromSnapshot,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'checked_at' => $this->checkedAt->toIso8601String(),
            'dates_changed_at' => $this->datesChangedAt->toDateString(),
            'php' => array_map(fn (Cycle $cycle): array => $cycle->toArray(), $this->php),
            'laravel' => array_map(fn (Cycle $cycle): array => $cycle->toArray(), $this->laravel),
        ];
    }

    public function php(?string $version): ?Cycle
    {
        return $this->find($this->php, $version);
    }

    public function laravel(?string $version): ?Cycle
    {
        return $this->find($this->laravel, $version);
    }

    /**
     * @return list<array<string, string|null>>
     */
    public function supportDates(): array
    {
        return array_map(function (Cycle $cycle): array {
            $dates = $cycle->toArray();
            unset($dates['latest']);

            return $dates;
        }, [...$this->php, ...$this->laravel]);
    }

    /**
     * @param  list<Cycle>  $cycles
     */
    private function find(array $cycles, ?string $version): ?Cycle
    {
        foreach ($cycles as $cycle) {
            if ($cycle->version === $version) {
                return $cycle;
            }
        }

        return null;
    }
}
