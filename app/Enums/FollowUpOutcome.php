<?php

namespace App\Enums;

enum FollowUpOutcome: string
{
    case Confirmed = 'confirmed';
    case NoResponse = 'no_response';
    case CallLater = 'call_later';
    case Interested = 'interested';
    case NotInterested = 'not_interested';
    case WrongNumber = 'wrong_number';
    case SwitchedOff = 'switched_off';

    public function label(): string
    {
        return match ($this) {
            self::Confirmed => 'Confirmed',
            self::NoResponse => 'No Response',
            self::CallLater => 'Call Later',
            self::Interested => 'Interested',
            self::NotInterested => 'Not Interested',
            self::WrongNumber => 'Wrong Number',
            self::SwitchedOff => 'Phone Switched Off',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($o) => [$o->value => $o->label()])->all();
    }
}
