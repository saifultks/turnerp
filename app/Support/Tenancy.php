<?php

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Resolves the "current company" for tenant scoping.
 *
 * In normal web requests the company is derived from the authenticated user.
 * During seeding, console commands, or impersonation it can be overridden
 * with Tenancy::set(). When no company can be resolved (e.g. guest), the
 * company global scope is skipped so unauthenticated flows still work.
 */
class Tenancy
{
    protected static ?int $companyId = null;

    protected static bool $overridden = false;

    public static function id(): ?int
    {
        if (static::$overridden) {
            return static::$companyId;
        }

        return Auth::user()?->company_id;
    }

    public static function check(): bool
    {
        return static::id() !== null;
    }

    public static function set(?int $companyId): void
    {
        static::$companyId = $companyId;
        static::$overridden = true;
    }

    public static function forget(): void
    {
        static::$companyId = null;
        static::$overridden = false;
    }

    /**
     * Run a callback as a specific company, restoring the previous context after.
     */
    public static function for(?int $companyId, callable $callback): mixed
    {
        $previousId = static::$companyId;
        $previousOverridden = static::$overridden;

        static::set($companyId);

        try {
            return $callback();
        } finally {
            static::$companyId = $previousId;
            static::$overridden = $previousOverridden;
        }
    }
}
