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

        $this->applyPlatformGatewaySettings();
    }

    /**
     * Gateway credentials entered from the platform admin override the .env
     * defaults at runtime. Keys are stored as `billing.<gateway>.<field>`.
     */
    private function applyPlatformGatewaySettings(): void
    {
        try {
            if (! Schema::hasTable('platform_settings')) {
                return;
            }
        } catch (\Throwable) {
            return; // DB not ready (e.g. during install)
        }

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
}
