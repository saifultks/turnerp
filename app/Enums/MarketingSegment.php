<?php

namespace App\Enums;

enum MarketingSegment: string
{
    case AllCustomers = 'all_customers';
    case NewCustomers = 'new_customers';
    case ReturningCustomers = 'returning_customers';
    case InactiveCustomers = 'inactive_customers';
    case LostCustomers = 'lost_customers';
    case B2bClients = 'b2b_clients';
    case ReorderClients = 'reorder_clients';
    case Contacts = 'contacts';

    public function label(): string
    {
        return match ($this) {
            self::AllCustomers => 'All Customers',
            self::NewCustomers => 'New Customers',
            self::ReturningCustomers => 'Returning Customers',
            self::InactiveCustomers => 'Inactive Customers',
            self::LostCustomers => 'Lost Customers',
            self::B2bClients => 'B2B Clients',
            self::ReorderClients => 'Reorder Opportunity Clients',
            self::Contacts => 'Imported Contacts',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }
}
