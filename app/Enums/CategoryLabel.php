<?php

namespace App\Enums;

enum CategoryLabel: string
{
    case Tree = 'tree';
    case Stable = 'stable';
    case Promotional = 'promotional';
    case Service = 'service';
    case Unclassified = 'unclassified';

    public function label(): string
    {
        return match ($this) {
            self::Tree => 'Alberatura',
            self::Stable => 'Secondaria stabile',
            self::Promotional => 'Promozionale o stagionale',
            self::Service => 'Di servizio',
            self::Unclassified => 'Da classificare',
        };
    }

    /**
     * Only stable secondary categories can be assigned by the pipeline.
     */
    public function assignable(): bool
    {
        return $this === self::Stable;
    }

    public function validAsDefaultCategory(): bool
    {
        return $this === self::Tree || $this === self::Stable;
    }
}
