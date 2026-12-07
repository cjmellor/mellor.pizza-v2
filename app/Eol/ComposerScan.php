<?php

declare(strict_types=1);

namespace App\Eol;

use JsonException;

final readonly class ComposerScan
{
    public const int MAX_BYTES = 2 * 1024 * 1024;

    public const int MAX_PACKAGES = 1500;

    /**
     * @param  list<array{name: string, version: string, dev: bool}>  $packages
     */
    public function __construct(
        public string $type,
        public ?string $phpConstraint = null,
        public ?string $phpPlatform = null,
        public ?string $laravelConstraint = null,
        public ?string $laravelInstalled = null,
        public array $packages = [],
    ) {}

    /**
     * @throws InvalidComposerFile
     */
    public static function parse(string $contents): self
    {
        if (mb_strlen($contents, '8bit') > self::MAX_BYTES) {
            throw new InvalidComposerFile('That file is over 2 MB. Paste a composer.lock or composer.json under 2 MB.');
        }

        try {
            $data = json_decode($contents, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new InvalidComposerFile("That isn't valid JSON. Paste the whole composer.lock or composer.json file, including the first { and the last }.");
        }

        if (! is_array($data) || array_is_list($data)) {
            throw new InvalidComposerFile("That doesn't look like a composer.lock or composer.json file.");
        }

        if (isset($data['packages']) || isset($data['packages-dev']) || isset($data['content-hash'])) {
            return self::fromLock($data);
        }

        if (isset($data['require']) || isset($data['require-dev']) || isset($data['config']) || isset($data['name'])) {
            return new self(
                type: 'json',
                phpConstraint: self::string($data['require']['php'] ?? null),
                phpPlatform: self::string($data['config']['platform']['php'] ?? null),
                laravelConstraint: self::string($data['require']['laravel/framework'] ?? null),
            );
        }

        throw new InvalidComposerFile("That doesn't look like a composer.lock or composer.json file.");
    }

    public function fileName(): string
    {
        return $this->type === 'lock' ? 'composer.lock' : 'composer.json';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function fromLock(array $data): self
    {
        $packages = [];

        foreach (['packages' => false, 'packages-dev' => true] as $key => $dev) {
            foreach (is_array($data[$key] ?? null) ? $data[$key] : [] as $package) {
                $name = self::string($package['name'] ?? null);
                $version = self::string($package['version'] ?? null);

                if ($name !== null && $version !== null && preg_match('#^[a-z0-9]([_.-]?[a-z0-9]+)*/[a-z0-9](([_.]|-{1,2})?[a-z0-9]+)*$#i', $name) === 1) {
                    $packages[] = ['name' => mb_strtolower($name), 'version' => $version, 'dev' => $dev];
                }
            }
        }

        if (count($packages) > self::MAX_PACKAGES) {
            throw new InvalidComposerFile('That lock file lists '.number_format(count($packages)).' packages. The checker handles up to '.number_format(self::MAX_PACKAGES).'.');
        }

        $laravel = collect($packages)->firstWhere('name', 'laravel/framework');

        return new self(
            type: 'lock',
            phpConstraint: self::string($data['platform']['php'] ?? null),
            phpPlatform: self::string($data['platform-overrides']['php'] ?? null),
            laravelInstalled: $laravel['version'] ?? null,
            packages: $packages,
        );
    }

    private static function string(mixed $value): ?string
    {
        return is_string($value) && mb_trim($value) !== '' ? mb_trim($value) : null;
    }
}
