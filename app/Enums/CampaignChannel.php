<?php

namespace App\Enums;

enum CampaignChannel: string
{
    case Email = 'email';
    case Sms = 'sms';
    case WhatsApp = 'whatsapp';
    case Push = 'push';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Sms => 'SMS',
            self::WhatsApp => 'WhatsApp',
            self::Email => 'Email',
            self::Push => 'Push Notification',
            self::Other => 'Others',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Sms => 'bg-sky-100 text-sky-700',
            self::WhatsApp => 'bg-green-100 text-green-700',
            self::Email => 'bg-blue-100 text-blue-700',
            self::Push => 'bg-amber-100 text-amber-700',
            self::Other => 'bg-violet-100 text-violet-700',
        };
    }

    public function hex(): string
    {
        return match ($this) {
            self::Email => '#3b82f6',
            self::Sms => '#0ea5e9',
            self::WhatsApp => '#22c55e',
            self::Push => '#f59e0b',
            self::Other => '#8b5cf6',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
