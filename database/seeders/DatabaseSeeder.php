<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Courier;
use App\Models\ReturnReason;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Roles;
use App\Support\Tenancy;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $company = Company::firstOrCreate(
            ['slug' => 'dtex'],
            [
                'name' => 'DTEX Commerce',
                'legal_name' => 'DTEX Commerce Ltd.',
                'email' => 'admin@dtex.test',
                'country' => 'Bangladesh',
                'currency' => 'BDT',
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@dtex.test'],
            [
                'company_id' => $company->id,
                'name' => 'Super Admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        $admin->syncRoles([Roles::SUPER_ADMIN]);

        Tenancy::for($company->id, function () {
            Warehouse::firstOrCreate(
                ['name' => 'Main Warehouse'],
                ['code' => 'MAIN', 'is_default' => true, 'is_active' => true]
            );

            foreach ([['Pieces', 'Pcs'], ['Pair', 'Pr'], ['Set', 'Set'], ['Dozen', 'Dzn']] as [$name, $code]) {
                Unit::firstOrCreate(['name' => $name], ['short_code' => $code]);
            }

            foreach ([['Steadfast', 'steadfast', 60], ['Pathao', 'pathao', 70], ['RedX', 'redx', 65], ['Paperfly', 'paperfly', 80]] as [$name, $type, $charge]) {
                Courier::firstOrCreate(['name' => $name], ['type' => $type, 'default_charge' => $charge]);
            }

            foreach (['Size Issue', 'Product Defective', 'Color Issue', 'Quality Issue', 'Wrong Item', 'Not as Described', 'Received Damaged', 'Changed Mind'] as $reason) {
                ReturnReason::firstOrCreate(['name' => $reason], ['applies_to' => 'both']);
            }
        });
    }
}
