<?php

declare(strict_types=1);

namespace App\Eol;

enum Status: string
{
    case Active = 'active';
    case SecurityOnly = 'security';
    case EndOfLife = 'eol';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actively supported',
            self::SecurityOnly => 'Security fixes only',
            self::EndOfLife => 'End of life',
        };
    }
}
