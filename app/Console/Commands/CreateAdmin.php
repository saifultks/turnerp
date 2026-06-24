<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Tenancy;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateAdmin extends Command
{
    protected $signature = 'dtex:create-admin
                            {--name= : Admin name}
                            {--email= : Admin email}
                            {--password= : Admin password}
                            {--company= : Company name}';

    protected $description = 'Create the Super Admin user + company (use after importing the SQL schema)';

    public function handle(): int
    {
        $name = $this->option('name') ?: $this->ask('Admin name');
        $email = $this->option('email') ?: $this->ask('Admin email');
        $password = $this->option('password') ?: $this->secret('Admin password (min 6 chars)');
        $companyName = $this->option('company') ?: $this->ask('Company name');

        $company = Company::firstOrCreate(
            ['slug' => Str::slug($companyName) ?: 'company'],
            ['name' => $companyName, 'country' => 'Bangladesh', 'currency' => 'BDT']
        );

        $user = User::firstOrCreate(
            ['email' => $email],
            ['company_id' => $company->id, 'name' => $name, 'password' => Hash::make($password), 'email_verified_at' => now()]
        );
        $user->syncRoles(['Super Admin']);

        Tenancy::for($company->id, fn () => Warehouse::firstOrCreate(
            ['name' => 'Main Warehouse'],
            ['code' => 'MAIN', 'is_default' => true, 'is_active' => true]
        ));

        file_put_contents(storage_path('app/installed'), 'installed at '.now());

        $this->info("✓ Company: {$company->name}");
        $this->info("✓ Admin: {$user->email} (Super Admin role)");
        $this->info('✓ Warehouse: Main Warehouse created');
        $this->info('✓ You can now log in at your domain.');

        return self::SUCCESS;
    }
}
