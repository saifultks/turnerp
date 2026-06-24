<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case NoResponse = 'no_response';
    case FollowUp01 = 'follow_up_01';
    case FollowUp02 = 'follow_up_02';
    case FollowUp03 = 'follow_up_03';
    case Hold = 'hold';
    case Cancel = 'cancel';
    case OrderPlaced = 'order_placed';
    case InPacking = 'in_packing';
    case ReadyToShip = 'ready_to_ship';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Return = 'return';
    case PartiallyDelivered = 'partially_delivered';
    case Exchange = 'exchange';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::NoResponse => 'No Response',
            self::FollowUp01 => 'Follow Up 01',
            self::FollowUp02 => 'Follow Up 02',
            self::FollowUp03 => 'Follow Up 03',
            self::Hold => 'Hold',
            self::Cancel => 'Cancel',
            self::OrderPlaced => 'Order Placed',
            self::InPacking => 'In Packing',
            self::ReadyToShip => 'Ready to Ship',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Return => 'Return',
            self::PartiallyDelivered => 'Partially Delivered',
            self::Exchange => 'Exchange',
        };
    }

    /** Tailwind badge classes for each status. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'bg-slate-100 text-slate-700',
            self::NoResponse => 'bg-amber-100 text-amber-800',
            self::FollowUp01, self::FollowUp02, self::FollowUp03 => 'bg-indigo-100 text-indigo-800',
            self::Hold => 'bg-orange-100 text-orange-800',
            self::Cancel => 'bg-red-100 text-red-700',
            self::OrderPlaced => 'bg-slate-100 text-slate-700',
            self::InPacking => 'bg-amber-100 text-amber-800',
            self::ReadyToShip => 'bg-cyan-100 text-cyan-800',
            self::Shipped => 'bg-blue-100 text-blue-800',
            self::Delivered => 'bg-green-100 text-green-800',
            self::Return => 'bg-rose-100 text-rose-800',
            self::PartiallyDelivered => 'bg-teal-100 text-teal-800',
            self::Exchange => 'bg-purple-100 text-purple-800',
        };
    }

    /** Statuses that represent the follow-up workflow. */
    public static function followUpStatuses(): array
    {
        return [self::Pending, self::NoResponse, self::FollowUp01, self::FollowUp02, self::FollowUp03, self::Hold];
    }

    /** B2B order lifecycle statuses. */
    public static function b2bStatuses(): array
    {
        return [self::OrderPlaced, self::InPacking, self::ReadyToShip, self::Shipped, self::Return, self::Delivered];
    }

    /** Retail statuses (everything except the B2B-only lifecycle stages). */
    public static function retailStatuses(): array
    {
        return array_values(array_filter(self::cases(), fn ($s) => ! in_array($s, [self::OrderPlaced, self::InPacking], true)));
    }

    /** @return array<string, string> value => label, for select inputs. */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }

    /** @return array<string, string> */
    public static function retailOptions(): array
    {
        return collect(self::retailStatuses())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }

    /** @return array<string, string> */
    public static function b2bOptions(): array
    {
        return collect(self::b2bStatuses())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }
}
