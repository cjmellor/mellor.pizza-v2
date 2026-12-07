<?php

declare(strict_types=1);

namespace App\Eol;

use Carbon\CarbonImmutable;

final readonly class Cycle
{
    public function __construct(
        public string $product,
        public string $version,
        public CarbonImmutable $releaseDate,
        public CarbonImmutable $activeEnd,
        public CarbonImmutable $securityEnd,
        public ?string $latest = null,
        public ?string $activeEndLabel = null,
        public ?string $phpMin = null,
        public ?string $phpMax = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            product: $data['product'],
            version: $data['version'],
            releaseDate: CarbonImmutable::parse($data['release_date'], 'UTC'),
            activeEnd: CarbonImmutable::parse($data['active_end'], 'UTC'),
            securityEnd: CarbonImmutable::parse($data['security_end'], 'UTC'),
            latest: $data['latest'] ?? null,
            activeEndLabel: $data['active_end_label'] ?? null,
            phpMin: $data['php_min'] ?? null,
            phpMax: $data['php_max'] ?? null,
        );
    }

    public static function date(CarbonImmutable $date): string
    {
        return $date->format('j F Y');
    }

    public static function days(int $days): string
    {
        return $days === 1 ? '1 day' : number_format($days).' days';
    }

    /**
     * @return array<string, string|null>
     */
    public function toArray(): array
    {
        return [
            'product' => $this->product,
            'version' => $this->version,
            'release_date' => $this->releaseDate->toDateString(),
            'active_end' => $this->activeEnd->toDateString(),
            'security_end' => $this->securityEnd->toDateString(),
            'latest' => $this->latest,
            'active_end_label' => $this->activeEndLabel,
            'php_min' => $this->phpMin,
            'php_max' => $this->phpMax,
        ];
    }

    public function name(): string
    {
        return ($this->product === 'php' ? 'PHP ' : 'Laravel ').$this->version;
    }

    public function status(CarbonImmutable $today): Status
    {
        return match (true) {
            $today->greaterThan($this->securityEnd) => Status::EndOfLife,
            $today->greaterThan($this->activeEnd) => Status::SecurityOnly,
            default => Status::Active,
        };
    }

    public function daysToSecurityEnd(CarbonImmutable $today): int
    {
        return (int) round($today->diffInDays($this->securityEnd));
    }

    public function daysText(CarbonImmutable $today): string
    {
        $days = $this->daysToSecurityEnd($today);

        return match (true) {
            $days < 0 => 'Reached end of life '.self::days(-$days).' ago',
            $days === 0 => 'Security support ends today',
            default => 'Security support ends in '.self::days($days),
        };
    }

    public function activeEndText(): string
    {
        return $this->activeEndLabel ?? self::date($this->activeEnd);
    }

    public function supportsPhp(string $php): bool
    {
        return $this->phpMin !== null && $this->phpMax !== null
            && version_compare($php, $this->phpMin, '>=')
            && version_compare($php, $this->phpMax, '<=');
    }

    public function phpRange(): ?string
    {
        if ($this->phpMin === null || $this->phpMax === null) {
            return null;
        }

        return $this->phpMin === $this->phpMax ? $this->phpMin : "{$this->phpMin} to {$this->phpMax}";
    }
}
