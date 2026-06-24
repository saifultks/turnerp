<?php

namespace App\Support;

/**
 * Central registry of ERP roles and permissions. Used by the seeder (and any
 * future company-provisioning flow) so role/permission definitions live in one
 * place. Super Admin bypasses all checks via a Gate::before hook.
 */
class Roles
{
    public const SUPER_ADMIN = 'Super Admin';

    public const ADMIN = 'Admin';

    public const FOLLOWUP_EXECUTIVE = 'Follow-up Executive';

    public const INVENTORY_MANAGER = 'Inventory Manager';

    public const ACCOUNTS_MANAGER = 'Accounts Manager';

    public const MARKETING_EXECUTIVE = 'Marketing Executive';

    public const B2B_MANAGER = 'B2B Manager';

    /**
     * All permissions grouped by module.
     *
     * @return array<string, string[]>
     */
    public static function permissionGroups(): array
    {
        return [
            'orders' => ['orders.view', 'orders.create', 'orders.update', 'orders.delete', 'orders.change_status'],
            'followups' => ['followups.view', 'followups.manage'],
            'products' => ['products.view', 'products.manage'],
            'inventory' => ['inventory.view', 'inventory.manage'],
            'customers' => ['customers.view', 'customers.manage'],
            'b2b' => ['b2b.view', 'b2b.manage'],
            'couriers' => ['couriers.view', 'couriers.manage'],
            'returns' => ['returns.view', 'returns.manage'],
            'finance' => ['finance.view', 'finance.manage'],
            'marketing' => ['marketing.view', 'marketing.manage'],
            'reports' => ['reports.view'],
            'settings' => ['settings.manage', 'users.manage'],
        ];
    }

    /** @return string[] */
    public static function allPermissions(): array
    {
        return array_merge(...array_values(static::permissionGroups()));
    }

    /**
     * Role => permissions map. Super Admin is intentionally omitted because it
     * is granted everything via Gate::before.
     *
     * @return array<string, string[]>
     */
    public static function rolePermissions(): array
    {
        $all = static::allPermissions();

        return [
            self::ADMIN => $all,
            self::FOLLOWUP_EXECUTIVE => [
                'orders.view', 'orders.change_status',
                'followups.view', 'followups.manage',
                'customers.view',
            ],
            self::INVENTORY_MANAGER => [
                'products.view', 'products.manage',
                'inventory.view', 'inventory.manage',
                'reports.view',
            ],
            self::ACCOUNTS_MANAGER => [
                'orders.view',
                'finance.view', 'finance.manage',
                'reports.view',
            ],
            self::MARKETING_EXECUTIVE => [
                'marketing.view', 'marketing.manage',
                'customers.view', 'b2b.view',
                'reports.view',
            ],
            self::B2B_MANAGER => [
                'b2b.view', 'b2b.manage',
                'orders.view', 'customers.view',
                'reports.view',
            ],
        ];
    }

    /** @return string[] */
    public static function allRoles(): array
    {
        return [
            self::SUPER_ADMIN,
            self::ADMIN,
            self::FOLLOWUP_EXECUTIVE,
            self::INVENTORY_MANAGER,
            self::ACCOUNTS_MANAGER,
            self::MARKETING_EXECUTIVE,
            self::B2B_MANAGER,
        ];
    }
}
