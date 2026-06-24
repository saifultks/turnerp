<?php

namespace App\Enums;

enum CourierServiceType: string
{
    case Regular = 'regular';
    case Express = 'express';
    case SameDay = 'same_day';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Regular',
            self::Express => 'Express',
            self::SameDay => 'Same Day',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Regular => 'bg-blue-100 text-blue-700',
            self::Express => 'bg-amber-100 text-amber-700',
            self::SameDay => 'bg-purple-100 text-purple-700',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }
}
