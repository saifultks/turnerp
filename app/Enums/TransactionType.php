<?php

namespace App\Enums;

enum TransactionType: string
{
    case Income = 'income';
    case Expense = 'expense';
    case Transfer = 'transfer';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function color(): string
    {
        return match ($this) {
            self::Income => 'bg-green-100 text-green-700',
            self::Expense => 'bg-red-100 text-red-700',
            self::Transfer => 'bg-blue-100 text-blue-700',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()])->all();
    }
}
