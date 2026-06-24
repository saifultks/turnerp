<?php

namespace App\Enums;

enum StockMovementType: string
{
    case In = 'in';
    case Out = 'out';
    case Adjustment = 'adjustment';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stock In',
            self::Out => 'Stock Out',
            self::Adjustment => 'Adjustment',
            self::TransferIn => 'Transfer In',
            self::TransferOut => 'Transfer Out',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::In, self::TransferIn => 'bg-green-100 text-green-800',
            self::Out, self::TransferOut => 'bg-red-100 text-red-700',
            self::Adjustment => 'bg-amber-100 text-amber-800',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    }
}
