<?php

declare(strict_types=1);

namespace App\Eol;

use Composer\Semver\Constraint\ConstraintInterface;
use Composer\Semver\VersionParser;
use Throwable;

final class Versions
{
    public static function phpMinor(?string $input): ?string
    {
        return preg_match('/^v?(\d+)\.(\d+)(?:\.(?:\d+|x|\*))?$/i', mb_trim((string) $input), $match) === 1
            ? "{$match[1]}.{$match[2]}"
            : null;
    }

    public static function laravelMajor(?string $input): ?string
    {
        return preg_match('/^v?(\d+)(?:\.(?:\d+|x|\*)){0,2}(?:-dev)?$/i', mb_trim((string) $input), $match) === 1
            ? $match[1]
            : null;
    }

    public static function isDev(string $version): bool
    {
        return str_starts_with($version, 'dev-') || str_ends_with($version, '-dev');
    }

    public static function constraint(?string $input): ?ConstraintInterface
    {
        if ($input === null || mb_trim($input) === '') {
            return null;
        }

        try {
            return (new VersionParser)->parseConstraints($input);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  list<Cycle>  $cycles
     * @return list<Cycle>
     */
    public static function allowedBy(ConstraintInterface $constraint, array $cycles): array
    {
        $parser = new VersionParser;

        return array_values(array_filter(
            $cycles,
            fn (Cycle $cycle): bool => $constraint->matches($parser->parseConstraints("{$cycle->version}.*")),
        ));
    }

    public static function satisfies(string $version, string $constraint): ?bool
    {
        try {
            $parser = new VersionParser;

            return $parser->parseConstraints($constraint)->matches($parser->parseConstraints('=='.$parser->normalize($version)));
        } catch (Throwable) {
            return null;
        }
    }
}
