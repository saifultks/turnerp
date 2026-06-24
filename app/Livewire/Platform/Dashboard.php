<?php

namespace App\Livewire\Platform;

use App\Models\Company;
use App\Models\Subscription;
use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        // Latest subscription per company, then keep the active ones.
        $latestIds = Subscription::selectRaw('MAX(id) as id')->groupBy('company_id')->pluck('id');
        $active = Subscription::with('plan')->whereIn('id', $latestIds)->get()->filter->isActive();

        return view('livewire.platform.dashboard', [
            'kpis' => [
                'tenants' => Company::count(),
                'active' => Company::where('is_active', true)->count(),
                'suspended' => Company::where('is_active', false)->count(),
                'users' => User::where('is_platform_admin', false)->count(),
                'new_month' => Company::where('created_at', '>=', now()->startOfMonth())->count(),
                'active_subs' => $active->count(),
                'mrr' => $active->sum(fn ($s) => $s->plan?->monthlyPrice() ?? 0),
            ],
            'recent' => Company::withCount('users')->latest()->limit(8)->get(),
        ])->layout('components.layouts.platform', ['title' => 'Dashboard']);
    }
}
