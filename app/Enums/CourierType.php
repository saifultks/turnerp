<?php

namespace App\Enums;

enum CourierType: string
{
    case Steadfast = 'steadfast';
    case Pathao = 'pathao';
    case RedX = 'redx';
    case Paperfly = 'paperfly';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Steadfast => 'Steadfast',
            self::Pathao => 'Pathao',
            self::RedX => 'RedX',
            self::Paperfly => 'Paperfly',
            self::Manual => 'Manual Courier',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    }
}
