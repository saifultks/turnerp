<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Platform Overview</h1><p class="text-sm text-slate-500">All tenants across DTEX Commerce ERP</p></div>

    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Total Tenants" :value="number_format($kpis['tenants'])" iconBg="bg-indigo-500" iconPath="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M15 9h.01M15 13h.01" />
        <x-stat-card label="MRR" :value="'৳'.number_format($kpis['mrr'], 0)" iconBg="bg-emerald-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Active Subs" :value="number_format($kpis['active_subs'])" iconBg="bg-green-500" iconPath="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Active Tenants" :value="number_format($kpis['active'])" iconBg="bg-blue-500" iconPath="M5 13l4 4L19 7" />
        <x-stat-card label="Suspended" :value="number_format($kpis['suspended'])" iconBg="bg-red-500" iconPath="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
        <x-stat-card label="New This Month" :value="number_format($kpis['new_month'])" iconBg="bg-amber-500" iconPath="M12 4v16m8-8H4" />
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3"><h2 class="text-base font-semibold text-slate-800">Recent Tenants</h2><a href="{{ route('platform.tenants') }}" wire:navigate class="text-xs font-semibold text-indigo-600">Manage All</a></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Company</th><th class="px-4 py-2.5">Slug</th><th class="px-4 py-2.5 text-right">Users</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Joined</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($recent as $t)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $t->name }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $t->slug }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $t->users_count }}</td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $t->is_active ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $t->is_active ? 'Active' : 'Suspended' }}</span></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $t->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-slate-400">No tenants yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
