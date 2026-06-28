<?php

namespace App\Providers;

use App\Models\PlatformSetting;
use App\Support\Roles;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Super Admin bypasses every permission check.
        Gate::before(function ($user, $ability) {
            return $user->hasRole(Roles::SUPER_ADMIN) ? true : null;
        });

        $this->applyPlatformSettings();
    }

    /**
     * Apply landlord settings at runtime: gateway credentials entered from the
     * platform admin (keys `billing.<gateway>.<field>`) override the .env
     * defaults, and the platform name overrides config('app.name').
     */
    private function applyPlatformSettings(): void
    {
        try {
            if (! Schema::hasTable('platform_settings')) {
                return;
            }
        } catch (\Throwable) {
            return; // DB not ready (e.g. during install)
        }

        if ($name = PlatformSetting::get('platform.name')) {
            config(['app.name' => $name]);
        }

        $this->applyMailSettings();

        foreach (PlatformSetting::map() as $key => $value) {
            if ($value === null || $value === '' || ! str_starts_with($key, 'billing.')) {
                continue;
            }
            [, $gateway, $field] = array_pad(explode('.', $key, 3), 3, null);
            if (! $gateway || ! $field) {
                continue;
            }
            // SSLCommerz keeps its own legacy config namespace.
            $target = $gateway === 'sslcommerz'
                ? "sslcommerz.{$field}"
                : "billing.gateways.{$gateway}.{$field}";
            config([$target => $value]);
        }
    }

    /** SMTP credentials entered from the platform admin override the mail config. */
    private function applyMailSettings(): void
    {
        $host = PlatformSetting::get('mail.host');
        if (! $host) {
            return; // keep .env mailer
        }

        $enc = PlatformSetting::get('mail.encryption', 'tls');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) PlatformSetting::get('mail.port', 587),
            'mail.mailers.smtp.username' => PlatformSetting::get('mail.username'),
            'mail.mailers.smtp.password' => PlatformSetting::get('mail.password'),
            'mail.mailers.smtp.encryption' => $enc === 'none' ? null : $enc,
            'mail.from.address' => PlatformSetting::get('mail.from_address', config('mail.from.address')),
            'mail.from.name' => PlatformSetting::get('mail.from_name', config('mail.from.name')),
        ]);
    }
}
