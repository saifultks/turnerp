<?php

namespace App\Models;

use App\Enums\InventoryMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'slug', 'subdomain', 'legal_name', 'email', 'website', 'phone', 'address',
    'city', 'country', 'currency', 'inventory_mode', 'logo_path', 'primary_color', 'secondary_color', 'settings', 'is_active', 'suspended_at',
])]
class Company extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'settings' => 'array',
            'inventory_mode' => InventoryMode::class,
        ];
    }

    /** Current inventory mode, defaulting to Clothing for existing tenants. */
    public function inventoryMode(): InventoryMode
    {
        return $this->inventory_mode ?? InventoryMode::Clothing;
    }

    /** Default preference values used when a setting has not been saved yet. */
    public static function defaultSettings(): array
    {
        return [
            // Business settings
            'date_format' => 'MMM DD, YYYY',
            'time_zone' => 'Asia/Dhaka',
            'fiscal_year_start' => 'July',
            'language' => 'English',
            // Default operation values
            'default_warehouse_id' => null,
            'default_payment_method' => 'cod',
            'default_courier' => null,
            'default_order_status' => 'pending',
            // System preference toggles
            'low_stock_alerts' => true,
            'auto_order_status' => true,
            'email_notifications' => true,
            'whatsapp_notifications' => false,
            'two_factor' => false,
            // Notification channels per event
            'notify_new_order' => ['email' => true, 'sms' => false],
            'notify_low_stock' => ['email' => true, 'sms' => false],
            'notify_delivery' => ['email' => true, 'sms' => true],
            // Enabled payment methods
            'payment_methods' => ['cod', 'bkash', 'nagad', 'bank_transfer', 'cash'],
            // Invoice customization
            'invoice_title' => 'Customer Invoice',
            'invoice_thanks' => 'Thank you for your business!',
            'invoice_footer_note' => '',
            'invoice_show_branding' => true,
        ];
    }

    /** Read a preference, falling back to the default. */
    public function setting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings ?? [], $key, $default ?? (self::defaultSettings()[$key] ?? null));
    }

    /** Merge and persist a set of preferences. */
    public function putSettings(array $values): void
    {
        $this->update(['settings' => array_merge($this->settings ?? [], $values)]);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function domains(): HasMany
    {
        return $this->hasMany(Domain::class);
    }

    /** The most recent subscription, if any. */
    public function subscription(): ?Subscription
    {
        return $this->subscriptions()->latest('id')->first();
    }

    /** Whether this tenant currently has an active, in-period subscription. */
    public function subscribed(): bool
    {
        return (bool) $this->subscription()?->isActive();
    }
}
