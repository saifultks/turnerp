<?php

namespace App\Livewire\Platform;

use App\Models\Company;
use App\Models\Domain;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Roles;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class Tenants extends Component
{
    use WithPagination;

    public string $search = '';

    public bool $showModal = false;

    // New tenant form
    public string $companyName = '';

    public string $currency = 'BDT';

    public string $inventoryMode = 'clothing';

    public string $adminName = '';

    public string $adminEmail = '';

    public string $adminPassword = '';

    public ?int $planId = null;

    public int $months = 1;

    // Manage-subscription modal
    public bool $showSub = false;

    public ?int $subCompanyId = null;

    public ?int $subPlanId = null;

    public int $subMonths = 1;

    // Domains modal
    public bool $showDomains = false;

    public ?int $domCompanyId = null;

    public string $domSubdomain = '';

    public string $newDomainHost = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->reset(['companyName', 'adminName', 'adminEmail', 'adminPassword']);
        $this->currency = 'BDT';
        $this->inventoryMode = 'clothing';
        $this->planId = Plan::where('is_active', true)->orderBy('sort_order')->value('id');
        $this->months = 1;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'companyName' => 'required|string|max:160',
            'currency' => 'required|string|max:8',
            'inventoryMode' => 'required|in:general,clothing',
            'adminName' => 'required|string|max:160',
            'adminEmail' => ['required', 'email', 'max:160', Rule::unique('users', 'email')],
            'adminPassword' => 'required|string|min:8',
            'planId' => 'nullable|exists:plans,id',
            'months' => 'required|integer|min:1|max:60',
        ]);

        $slug = Str::slug($data['companyName']) ?: 'company';
        $base = $slug;
        $i = 1;
        while (Company::where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$i;
        }

        $company = Company::create([
            'name' => $data['companyName'],
            'slug' => $slug,
            'subdomain' => $slug,
            'email' => $data['adminEmail'],
            'currency' => $data['currency'],
            'inventory_mode' => $data['inventoryMode'],
            'country' => 'Bangladesh',
            'is_active' => true,
        ]);

        Tenancy::for($company->id, function () use ($company, $data) {
            $user = User::create([
                'company_id' => $company->id,
                'name' => $data['adminName'],
                'email' => $data['adminEmail'],
                'password' => Hash::make($data['adminPassword']),
                'email_verified_at' => now(),
                'is_active' => true,
            ]);
            $user->syncRoles([Roles::SUPER_ADMIN]);

            Warehouse::firstOrCreate(['name' => 'Main Warehouse'], ['code' => 'MAIN', 'is_default' => true, 'is_active' => true]);
        });

        if ($this->planId) {
            $plan = Plan::find($this->planId);
            Subscription::create([
                'company_id' => $company->id,
                'plan_id' => $plan?->id,
                'status' => 'active',
                'amount' => $plan?->price ?? 0,
                'started_at' => now()->toDateString(),
                'ends_at' => now()->addMonths($this->months)->toDateString(),
            ]);
        }

        $this->showModal = false;
        session()->flash('platform', "Tenant '{$company->name}' created with admin {$data['adminEmail']}.");
    }

    public function openSub(int $companyId): void
    {
        $company = Company::findOrFail($companyId);
        $current = $company->subscription();
        $this->subCompanyId = $company->id;
        $this->subPlanId = $current?->plan_id ?? Plan::where('is_active', true)->orderBy('sort_order')->value('id');
        $this->subMonths = 1;
        $this->resetErrorBag();
        $this->showSub = true;
    }

    public function saveSub(): void
    {
        $this->validate([
            'subPlanId' => 'required|exists:plans,id',
            'subMonths' => 'required|integer|min:1|max:60',
        ]);

        $company = Company::findOrFail($this->subCompanyId);
        $plan = Plan::find($this->subPlanId);
        $current = $company->subscription();
        // Extend from the current end date if still active, otherwise from today.
        $base = ($current && $current->ends_at && ! $current->ends_at->isPast()) ? $current->ends_at->copy() : now();

        Subscription::create([
            'company_id' => $company->id,
            'plan_id' => $plan->id,
            'status' => 'active',
            'amount' => $plan->price,
            'started_at' => now()->toDateString(),
            'ends_at' => $base->addMonths($this->subMonths)->toDateString(),
        ]);

        $this->showSub = false;
        session()->flash('platform', "{$company->name} subscribed to {$plan->name} (+{$this->subMonths} month(s)).");
    }

    public function cancelSub(int $companyId): void
    {
        $sub = Company::findOrFail($companyId)->subscription();
        $sub?->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        session()->flash('platform', 'Subscription cancelled — tenant will lose access.');
    }

    // ---- Domains ----

    public function openDomains(int $companyId): void
    {
        $company = Company::findOrFail($companyId);
        $this->domCompanyId = $company->id;
        $this->domSubdomain = $company->subdomain ?? '';
        $this->newDomainHost = '';
        $this->resetErrorBag();
        $this->showDomains = true;
    }

    public function saveSubdomain(): void
    {
        $this->validate([
            'domSubdomain' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9-]+$/', Rule::unique('companies', 'subdomain')->ignore($this->domCompanyId)],
        ], ['domSubdomain.regex' => 'Use lowercase letters, numbers and hyphens only.']);

        Company::findOrFail($this->domCompanyId)->update(['subdomain' => $this->domSubdomain ?: null]);
        session()->flash('platform', 'Subdomain updated.');
    }

    public function addDomain(): void
    {
        $data = $this->validate([
            'newDomainHost' => ['required', 'string', 'max:191', 'regex:/^([a-z0-9-]+\.)+[a-z]{2,}$/i', Rule::unique('domains', 'host')],
        ], ['newDomainHost.regex' => 'Enter a valid domain like shop.acme.com.']);

        Domain::create([
            'company_id' => $this->domCompanyId,
            'host' => strtolower($data['newDomainHost']),
            'verified_at' => null,
        ]);
        $this->newDomainHost = '';
        session()->flash('platform', 'Custom domain added — point its DNS to the server, then mark it verified.');
    }

    public function toggleVerify(int $domainId): void
    {
        $d = Domain::findOrFail($domainId);
        $d->update(['verified_at' => $d->verified_at ? null : now()]);
    }

    public function deleteDomain(int $domainId): void
    {
        Domain::findOrFail($domainId)->delete();
        session()->flash('platform', 'Domain removed.');
    }

    public function toggleSuspend(int $companyId): void
    {
        $company = Company::findOrFail($companyId);
        $company->update([
            'is_active' => ! $company->is_active,
            'suspended_at' => $company->is_active ? now() : null,
        ]);
        session()->flash('platform', $company->is_active ? "{$company->name} activated." : "{$company->name} suspended.");
    }

    public function loginAs(int $companyId)
    {
        $admin = User::where('company_id', $companyId)
            ->whereHas('roles', fn ($q) => $q->where('name', Roles::SUPER_ADMIN))
            ->first()
            ?? User::where('company_id', $companyId)->first();

        if (! $admin) {
            session()->flash('platform', 'This tenant has no users to log in as.');

            return null;
        }

        session(['impersonator_id' => auth()->id()]);
        Auth::login($admin);

        return redirect('/dashboard');
    }

    public function delete(int $companyId): void
    {
        $company = Company::findOrFail($companyId);
        $name = $company->name;
        // Users aren't cascade-deleted by the FK, so remove them explicitly first.
        User::where('company_id', $company->id)->delete();
        $company->delete(); // cascades to scoped tenant data (orders, products, etc.)
        session()->flash('platform', "Tenant '{$name}' and all its data were permanently deleted.");
    }

    public function render()
    {
        $tenants = Company::query()
            ->withCount('users')
            ->when($this->search, fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('slug', 'like', "%{$this->search}%"))
            ->latest()->paginate(15);

        return view('livewire.platform.tenants', [
            'tenants' => $tenants,
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
        ])->layout('components.layouts.platform', ['title' => 'Tenants']);
    }
}
