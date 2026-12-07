<?php

declare(strict_types=1);

namespace App\Eol;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

final class Advisories
{
    public const string URL = 'https://packagist.org/api/security-advisories/';

    public const int BATCH_SIZE = 100;

    private const int TIMEOUT_SECONDS = 8;

    private const array SEVERITY_ORDER = ['critical' => 0, 'high' => 1, 'medium' => 2, 'low' => 3];

    public static function cacheKey(string $package): string
    {
        return "eol.advisories.{$package}";
    }

    /**
     * @param  list<array{name: string, version: string, dev: bool}>  $packages
     * @return array{available: bool, findings: list<array<string, mixed>>, checked: int, skipped: list<string>, checked_at: CarbonImmutable}
     */
    public function check(array $packages): array
    {
        $checkable = array_values(array_filter($packages, fn (array $package): bool => ! Versions::isDev($package['version'])));
        $skipped = array_values(array_map(fn (array $package): string => $package['name'], array_filter($packages, fn (array $package): bool => Versions::isDev($package['version']))));

        $advisories = $this->lookup(array_values(array_unique(array_column($checkable, 'name'))));

        return [
            'available' => $advisories !== null,
            'findings' => $advisories === null ? [] : $this->findings($checkable, $advisories),
            'checked' => count($checkable),
            'skipped' => $skipped,
            'checked_at' => CarbonImmutable::now('UTC'),
        ];
    }

    /**
     * Cache only the names Packagist returns. Caching every requested name would store private package names from pasted files.
     *
     * @param  list<string>  $names
     * @return array<string, list<array<string, mixed>>>|null
     */
    private function lookup(array $names): ?array
    {
        $advisories = [];
        $uncached = [];

        foreach ($names as $name) {
            $cached = Cache::get(self::cacheKey($name));

            if (is_array($cached)) {
                $advisories[$name] = $cached;
            } else {
                $uncached[] = $name;
            }
        }

        foreach (array_chunk($uncached, self::BATCH_SIZE) as $batch) {
            try {
                $response = Http::timeout(self::TIMEOUT_SECONDS)
                    ->retry(2, 500, throw: false)
                    ->acceptJson()
                    ->withBody(implode('&', array_map(fn (string $name): string => 'packages[]='.rawurlencode($name), $batch)), 'application/x-www-form-urlencoded')
                    ->post(self::URL);
            } catch (Throwable $exception) {
                Log::warning('Packagist advisory check failed', ['error' => $exception::class]);

                return null;
            }

            $body = $response->json();

            if (! $response->successful() || ! is_array($body['advisories'] ?? null)) {
                Log::warning('Packagist advisory check failed', ['status' => $response->status()]);

                return null;
            }

            foreach ($batch as $name) {
                if (! array_key_exists($name, $body['advisories']) || ! is_array($body['advisories'][$name])) {
                    continue;
                }

                $advisories[$name] = array_values(array_map(fn (array $advisory): array => [
                    'title' => (string) ($advisory['title'] ?? 'Untitled advisory'),
                    'link' => is_string($advisory['link'] ?? null) && str_starts_with($advisory['link'], 'https://') ? $advisory['link'] : null,
                    'cve' => is_string($advisory['cve'] ?? null) ? $advisory['cve'] : null,
                    'affected' => (string) ($advisory['affectedVersions'] ?? ''),
                    'severity' => is_string($advisory['severity'] ?? null) ? mb_strtolower($advisory['severity']) : null,
                    'reported_at' => is_string($advisory['reportedAt'] ?? null) ? $advisory['reportedAt'] : null,
                ], array_filter($body['advisories'][$name], 'is_array')));

                Cache::put(self::cacheKey($name), $advisories[$name], now()->addHour());
            }
        }

        return $advisories;
    }

    /**
     * @param  list<array{name: string, version: string, dev: bool}>  $packages
     * @param  array<string, list<array<string, mixed>>>  $advisories
     * @return list<array<string, mixed>>
     */
    private function findings(array $packages, array $advisories): array
    {
        $findings = [];

        foreach ($packages as $package) {
            foreach ($advisories[$package['name']] ?? [] as $advisory) {
                if (Versions::satisfies($package['version'], $advisory['affected']) !== true) {
                    continue;
                }

                $findings[] = [
                    ...$package,
                    ...$advisory,
                    'fixed_in' => $this->fixedIn($package['version'], $advisory['affected']),
                ];
            }
        }

        usort($findings, fn (array $a, array $b): int => [self::SEVERITY_ORDER[$a['severity']] ?? 4, $a['name']] <=> [self::SEVERITY_ORDER[$b['severity']] ?? 4, $b['name']]);

        return $findings;
    }

    private function fixedIn(string $version, string $affected): ?string
    {
        foreach (preg_split('/\s*\|\|?\s*/', $affected) ?: [] as $range) {
            if (Versions::satisfies($version, $range) === true && preg_match('/<\s*v?(\d[^\s,|]*)/', $range, $match) === 1) {
                return $match[1];
            }
        }

        return null;
    }
}
