<?php

namespace App\Enums;

enum OrderSource: string
{
    case Website = 'website';
    case Shopify = 'shopify';
    case WooCommerce = 'woocommerce';
    case Facebook = 'facebook';
    case Instagram = 'instagram';
    case WhatsApp = 'whatsapp';
    case Phone = 'phone';
    case Pos = 'pos';
    case B2BPortal = 'b2b_portal';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::Shopify => 'Shopify',
            self::WooCommerce => 'WooCommerce',
            self::Facebook => 'Facebook',
            self::Instagram => 'Instagram',
            self::WhatsApp => 'WhatsApp',
            self::Phone => 'Phone Order',
            self::Pos => 'POS',
            self::B2BPortal => 'B2B Portal',
            self::Manual => 'Manual Entry',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    }

    /** Tailwind classes for the source icon chip. */
    public function color(): string
    {
        return match ($this) {
            self::Website => 'bg-slate-100 text-slate-600',
            self::Shopify => 'bg-green-100 text-green-700',
            self::WooCommerce => 'bg-purple-100 text-purple-700',
            self::Facebook => 'bg-blue-100 text-blue-700',
            self::Instagram => 'bg-pink-100 text-pink-700',
            self::WhatsApp => 'bg-emerald-100 text-emerald-700',
            self::Phone => 'bg-cyan-100 text-cyan-700',
            self::Pos => 'bg-amber-100 text-amber-700',
            self::B2BPortal => 'bg-indigo-100 text-indigo-700',
            self::Manual => 'bg-slate-100 text-slate-500',
        };
    }

    /** Heroicon-style outline path for the source. */
    public function iconPath(): string
    {
        return match ($this) {
            self::Website => 'M21 12a9 9 0 11-18 0 9 9 0 0118 0zM3.6 9h16.8M3.6 15h16.8M12 3a15 15 0 010 18M12 3a15 15 0 000 18',
            self::Shopify => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
            self::WooCommerce => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6A1 1 0 005.6 19H17m0 0a2 2 0 100 4 2 2 0 000-4zm-9 2a2 2 0 11-4 0 2 2 0 014 0z',
            self::Facebook => 'M13 10h3l.5-3H13V5.5c0-.8.3-1.5 1.5-1.5H16V1.4C15.6 1.3 14.7 1 13.6 1 11.3 1 10 2.4 10 4.9V7H7v3h3v9h3v-9z',
            self::Instagram => 'M4 8a4 4 0 014-4h8a4 4 0 014 4v8a4 4 0 01-4 4H8a4 4 0 01-4-4V8zm8 1a3 3 0 100 6 3 3 0 000-6zm4.5-1.5h.01',
            self::WhatsApp => 'M3 21l1.6-4A8 8 0 1112 20a8 8 0 01-4-1L3 21z',
            self::Phone => 'M3 5a2 2 0 012-2h3.3a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.52 5.52l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z',
            self::Pos => 'M9 17v-2m3 2v-4m3 4v-6M4 5h16a1 1 0 011 1v10a1 1 0 01-1 1H4a1 1 0 01-1-1V6a1 1 0 011-1z',
            self::B2BPortal => 'M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M15 9h.01M15 13h.01',
            self::Manual => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z',
        };
    }
}
