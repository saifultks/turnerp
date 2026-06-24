<?php

namespace App\Enums;

enum ClientType: string
{
    case Retailer = 'retailer';
    case Wholesaler = 'wholesaler';
    case Distributor = 'distributor';
    case Corporate = 'corporate';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    }
}
