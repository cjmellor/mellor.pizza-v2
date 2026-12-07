<?php

declare(strict_types=1);

namespace App\Eol;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

use function Illuminate\Support\defer;

final class EolData
{
    public const string CACHE_KEY = 'eol.dataset';

    public const string FAILED_KEY = 'eol.refresh-failed';

    public const string PHP_URL = 'https://endoflife.date/api/php.json';

    public const string LARAVEL_URL = 'https://endoflife.date/api/laravel.json';

    public const string PHP_NET_URL = 'https://www.php.net/releases/branches.php';

    public const string LARAVEL_DOCS_URL = 'https://raw.githubusercontent.com/laravel/docs/%d.x/releases.md';

    private const int FRESH_HOURS = 12;

    private const int TIMEOUT_SECONDS = 5;

    private const string OLDEST_PHP = '7.4';

    private const int OLDEST_LARAVEL = 8;

    public static function snapshotPath(): string
    {
        return resource_path('data/eol-snapshot.json');
    }

    public function current(): Dataset
    {
        $cached = Cache::get(self::CACHE_KEY);

        if (! is_array($cached)) {
            return (Cache::has(self::FAILED_KEY) ? null : $this->refresh()) ?? $this->snapshot();
        }

        $dataset = Dataset::fromArray($cached);

        if ($dataset->checkedAt->addHours(self::FRESH_HOURS)->isPast() && ! Cache::has(self::FAILED_KEY)) {
            defer(fn () => $this->refresh(), 'eol-refresh');
        }

        return $dataset;
    }

    public function refresh(): ?Dataset
    {
        try {
            $dataset = $this->fetch();
        } catch (Throwable $exception) {
            Log::warning('EOL data refresh failed', ['error' => $exception->getMessage()]);
            Cache::put(self::FAILED_KEY, true, now()->addMinutes(10));

            return null;
        }

        Cache::forever(self::CACHE_KEY, $dataset->toArray());
        Cache::forget(self::FAILED_KEY);

        return $dataset;
    }

    public function snapshot(): Dataset
    {
        return Dataset::fromArray(json_decode((string) file_get_contents(self::snapshotPath()), true, flags: JSON_THROW_ON_ERROR), fromSnapshot: true);
    }

    public function writeSnapshot(Dataset $dataset): void
    {
        file_put_contents(self::snapshotPath(), json_encode($dataset->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
    }

    private function fetch(): Dataset
    {
        $responses = Http::pool(fn (Pool $pool): array => [
            $pool->as('php')->timeout(self::TIMEOUT_SECONDS)->acceptJson()->get(self::PHP_URL),
            $pool->as('laravel')->timeout(self::TIMEOUT_SECONDS)->acceptJson()->get(self::LARAVEL_URL),
            $pool->as('phpnet')->timeout(self::TIMEOUT_SECONDS)->acceptJson()->get(self::PHP_NET_URL),
        ]);

        $php = $this->mergePhpNet($this->endOfLifeCycles('php', $this->json($responses['php'], self::PHP_URL)), $responses['phpnet']);
        $laravel = $this->endOfLifeCycles('laravel', $this->json($responses['laravel'], self::LARAVEL_URL));

        if ($php === [] || $laravel === []) {
            throw new RuntimeException('endoflife.date returned no usable PHP or Laravel cycles');
        }

        $laravel = $this->mergeLaravelDocs($laravel);
        $today = CarbonImmutable::now('UTC');
        $previous = $this->previous();

        $dataset = new Dataset($php, $laravel, $today, $today->startOfDay());

        return $previous && $previous->supportDates() === $dataset->supportDates()
            ? new Dataset($php, $laravel, $today, $previous->datesChangedAt)
            : $dataset;
    }

    private function previous(): ?Dataset
    {
        $cached = Cache::get(self::CACHE_KEY);

        try {
            return is_array($cached) ? Dataset::fromArray($cached) : $this->snapshot();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @return array<mixed>
     */
    private function json(mixed $response, string $url): array
    {
        if (! $response instanceof Response || ! $response->successful() || ! is_array($response->json())) {
            throw new RuntimeException("Could not fetch {$url}");
        }

        return $response->json();
    }

    /**
     * @param  array<mixed>  $rows
     * @return list<Cycle>
     */
    private function endOfLifeCycles(string $product, array $rows): array
    {
        $cycles = [];

        foreach ($rows as $row) {
            $version = is_array($row) ? (string) ($row['cycle'] ?? '') : '';
            $wanted = $product === 'php'
                ? preg_match('/^\d+\.\d+$/', $version) === 1 && version_compare($version, self::OLDEST_PHP, '>=')
                : preg_match('/^\d+$/', $version) === 1 && (int) $version >= self::OLDEST_LARAVEL;

            if (! $wanted || ! $this->isDate($row['releaseDate'] ?? null) || ! $this->isDate($row['support'] ?? null) || ! $this->isDate($row['eol'] ?? null)) {
                continue;
            }

            preg_match('/^(\d+\.\d+)\s*-\s*(\d+\.\d+)$/', (string) ($row['supportedPhpVersions'] ?? ''), $range);

            $cycles[] = new Cycle(
                product: $product,
                version: $version,
                releaseDate: CarbonImmutable::parse($row['releaseDate'], 'UTC'),
                activeEnd: CarbonImmutable::parse($row['support'], 'UTC'),
                securityEnd: CarbonImmutable::parse($row['eol'], 'UTC'),
                latest: is_string($row['latest'] ?? null) ? $row['latest'] : null,
                phpMin: $range[1] ?? null,
                phpMax: $range[2] ?? null,
            );
        }

        return $this->newestFirst($cycles);
    }

    /**
     * @param  list<Cycle>  $cycles
     * @return list<Cycle>
     */
    private function mergePhpNet(array $cycles, mixed $response): array
    {
        $branches = $response instanceof Response && $response->successful() && is_array($response->json()) ? $response->json() : [];
        $byVersion = collect($cycles)->keyBy('version')->all();

        foreach ($branches as $branch) {
            $version = is_array($branch) ? (string) ($branch['branch'] ?? '') : '';

            if (preg_match('/^\d+\.\d+$/', $version) !== 1 || version_compare($version, self::OLDEST_PHP, '<')
                || ! $this->isDate($branch['initial_release'] ?? null) || ! $this->isDate($branch['active_support_end'] ?? null) || ! $this->isDate($branch['security_support_end'] ?? null)) {
                continue;
            }

            $official = new Cycle(
                product: 'php',
                version: $version,
                releaseDate: CarbonImmutable::parse($branch['initial_release'], 'UTC')->startOfDay(),
                activeEnd: CarbonImmutable::parse($branch['active_support_end'], 'UTC')->startOfDay(),
                securityEnd: CarbonImmutable::parse($branch['security_support_end'], 'UTC')->startOfDay(),
                latest: is_string($branch['latest'] ?? null) ? $branch['latest'] : ($byVersion[$version]->latest ?? null),
            );

            $existing = $byVersion[$version] ?? null;

            if ($existing && $this->datesDiffer($existing, $official)) {
                Log::warning("EOL data: php.net and endoflife.date disagree on PHP {$version}; using php.net", [
                    'endoflife' => $existing->toArray(),
                    'php.net' => $official->toArray(),
                ]);
            }

            $byVersion[$version] = $official;
        }

        return $this->newestFirst(array_values($byVersion));
    }

    /**
     * @param  list<Cycle>  $cycles
     * @return list<Cycle>
     */
    private function mergeLaravelDocs(array $cycles): array
    {
        $url = sprintf(self::LARAVEL_DOCS_URL, (int) $cycles[0]->version);

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)->get($url);
        } catch (Throwable) {
            return $cycles;
        }

        if (! $response->successful()) {
            return $cycles;
        }

        preg_match_all('/^\|\s*(\d+)\s*\|\s*(\d+\.\d+)\s*-\s*(\d+\.\d+)\s*\|\s*([^|]+?)\s*\|\s*([^|]+?)\s*\|\s*([^|]+?)\s*\|\s*$/m', $response->body(), $rows, PREG_SET_ORDER);
        $docs = collect($rows)->keyBy(1);

        return array_map(function (Cycle $cycle) use ($docs): Cycle {
            $row = $docs->get($cycle->version);

            if ($row === null) {
                return $cycle;
            }

            [$activeEnd, $activeEndLabel] = $this->docsDate($row[5], $cycle->activeEnd);

            $merged = new Cycle(
                product: 'laravel',
                version: $cycle->version,
                releaseDate: $this->docsDate($row[4], $cycle->releaseDate)[0],
                activeEnd: $activeEnd,
                securityEnd: $this->docsDate($row[6], $cycle->securityEnd)[0],
                latest: $cycle->latest,
                activeEndLabel: $activeEndLabel,
                phpMin: $row[2],
                phpMax: $row[3],
            );

            if ($this->datesDiffer($merged, $cycle) || $merged->phpMin !== $cycle->phpMin || $merged->phpMax !== $cycle->phpMax) {
                Log::warning("EOL data: Laravel's docs and endoflife.date disagree on Laravel {$cycle->version}; using the docs", [
                    'endoflife' => $cycle->toArray(),
                    'docs' => $merged->toArray(),
                ]);
            }

            return $merged;
        }, $cycles);
    }

    /**
     * @return array{0: CarbonImmutable, 1: string|null}
     */
    private function docsDate(string $cell, CarbonImmutable $fallback): array
    {
        if (preg_match('/^Q([1-4])\s+(\d{4})$/', $cell, $quarter) === 1) {
            $start = CarbonImmutable::create((int) $quarter[2], ((int) $quarter[1] - 1) * 3 + 1, 1, timezone: 'UTC');
            $end = $start->endOfQuarter()->startOfDay();
            $date = $fallback->between($start, $end) ? $fallback : $end;

            return [$date, "Q{$quarter[1]} {$quarter[2]} (expected)"];
        }

        try {
            return [CarbonImmutable::createFromFormat('!F j, Y', preg_replace('/(\d+)(st|nd|rd|th)\b/', '$1', $cell), 'UTC') ?: $fallback, null];
        } catch (Throwable) {
            return [$fallback, null];
        }
    }

    private function datesDiffer(Cycle $a, Cycle $b): bool
    {
        return ! $a->releaseDate->equalTo($b->releaseDate) || ! $a->activeEnd->equalTo($b->activeEnd) || ! $a->securityEnd->equalTo($b->securityEnd);
    }

    private function isDate(mixed $value): bool
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value) === 1;
    }

    /**
     * @param  list<Cycle>  $cycles
     * @return list<Cycle>
     */
    private function newestFirst(array $cycles): array
    {
        usort($cycles, fn (Cycle $a, Cycle $b): int => version_compare($b->version, $a->version));

        return $cycles;
    }
}
