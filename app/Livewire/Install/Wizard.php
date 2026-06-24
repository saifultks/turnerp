<?php

namespace App\Livewire\Install;

use App\Models\Company;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Roles;
use App\Support\Tenancy;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Component;

class Wizard extends Component
{
    public int $step = 1;

    // DB
    public string $dbHost = '127.0.0.1';

    public string $dbPort = '3306';

    public string $dbName = '';

    public string $dbUser = 'root';

    public string $dbPass = '';

    public ?string $dbError = null;

    // Admin
    public string $adminName = '';

    public string $adminEmail = '';

    public string $adminPassword = '';

    // Company
    public string $companyName = '';

    public string $companyEmail = '';

    public bool $done = false;

    public function mount(): void
    {
        if (file_exists(storage_path('app/installed'))) {
            redirect('/');
        }
    }

    public function requirements(): array
    {
        $checks = [
            'PHP >= 8.2' => version_compare(PHP_VERSION, '8.2', '>='),
        ];
        foreach (['pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'ctype', 'json', 'bcmath', 'fileinfo'] as $ext) {
            $checks["ext-{$ext}"] = extension_loaded($ext);
        }
        $checks['storage/ writable'] = is_writable(storage_path());
        $checks['bootstrap/cache writable'] = is_writable(base_path('bootstrap/cache'));

        return $checks;
    }

    public function next(): void
    {
        $this->step = min($this->step + 1, 6);
    }

    public function back(): void
    {
        $this->step = max($this->step - 1, 1);
    }

    public function testAndSaveDatabase(): void
    {
        $this->validate([
            'dbHost' => 'required', 'dbPort' => 'required', 'dbName' => 'required', 'dbUser' => 'required',
        ]);
        $this->dbError = null;

        try {
            new \PDO("mysql:host={$this->dbHost};port={$this->dbPort};dbname={$this->dbName}", $this->dbUser, $this->dbPass);
        } catch (\Throwable $e) {
            $this->dbError = 'Connection failed: '.$e->getMessage();

            return;
        }

        $this->writeEnv([
            'DB_CONNECTION' => 'mysql',
            'DB_HOST' => $this->dbHost,
            'DB_PORT' => $this->dbPort,
            'DB_DATABASE' => $this->dbName,
            'DB_USERNAME' => $this->dbUser,
            'DB_PASSWORD' => $this->dbPass,
        ]);

        $this->next();
    }

    public function saveAdmin(): void
    {
        $this->validate([
            'adminName' => 'required|string|max:255',
            'adminEmail' => 'required|email|max:255',
            'adminPassword' => 'required|string|min:6',
        ]);
        $this->next();
    }

    public function install(): void
    {
        $this->validate([
            'companyName' => 'required|string|max:255',
            'companyEmail' => 'nullable|email|max:255',
        ]);

        Artisan::call('migrate', ['--force' => true]);
        (new RolePermissionSeeder)->run();

        $company = Company::firstOrCreate(
            ['slug' => Str::slug($this->companyName) ?: 'company'],
            ['name' => $this->companyName, 'email' => $this->companyEmail, 'country' => 'Bangladesh', 'currency' => 'BDT']
        );

        $admin = User::firstOrCreate(
            ['email' => $this->adminEmail],
            ['company_id' => $company->id, 'name' => $this->adminName, 'password' => Hash::make($this->adminPassword), 'email_verified_at' => now()]
        );
        $admin->syncRoles([Roles::SUPER_ADMIN]);

        Tenancy::for($company->id, fn () => Warehouse::firstOrCreate(['name' => 'Main Warehouse'], ['code' => 'MAIN', 'is_default' => true, 'is_active' => true]));

        file_put_contents(storage_path('app/installed'), 'installed at '.now());

        $this->done = true;
        $this->step = 6;
    }

    private function writeEnv(array $values): void
    {
        $path = base_path('.env');
        if (! file_exists($path)) {
            return;
        }
        $env = file_get_contents($path);
        foreach ($values as $key => $value) {
            $value = str_contains($value, ' ') ? '"'.$value.'"' : $value;
            $pattern = "/^{$key}=.*$/m";
            $env = preg_match($pattern, $env)
                ? preg_replace($pattern, "{$key}={$value}", $env)
                : $env."\n{$key}={$value}";
        }
        file_put_contents($path, $env);
    }

    public function render()
    {
        return view('livewire.install.wizard', ['requirements' => $this->requirements()])
            ->layout('components.layouts.install');
    }
}
