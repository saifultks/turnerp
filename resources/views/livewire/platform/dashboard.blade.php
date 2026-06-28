<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Platform Overview</h1><p class="text-sm text-slate-500">All tenants across DTEX Commerce ERP</p></div>

    {{-- KPI row --}}
    <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Total Tenants" :value="number_format($kpis['tenants'])" iconBg="bg-indigo-500" iconPath="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M15 9h.01M15 13h.01" />
        <x-stat-card label="MRR" :value="'৳'.number_format($kpis['mrr'], 0)" iconBg="bg-emerald-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="ARR" :value="'৳'.number_format($kpis['arr'], 0)" iconBg="bg-teal-500" iconPath="M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z" />
        <x-stat-card label="Active Subs" :value="number_format($kpis['active_subs'])" iconBg="bg-green-500" iconPath="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Active Tenants" :value="number_format($kpis['active'])" iconBg="bg-blue-500" iconPath="M5 13l4 4L19 7" />
        <x-stat-card label="Suspended" :value="number_format($kpis['suspended'])" iconBg="bg-red-500" iconPath="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
    </div>

    {{-- Charts row: tenant growth + MRR trend --}}
    <div class="mb-6 grid gap-4 lg:grid-cols-2">
        {{-- Tenant growth (cumulative) --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-800">Tenant Growth</h2>
                <span class="text-xs text-slate-400">last 12 months</span>
            </div>
            <svg viewBox="0 0 700 220" class="mt-3 w-full" style="height:200px" preserveAspectRatio="none">
                @foreach ([0,0.25,0.5,0.75,1] as $g)<line x1="0" y1="{{ 24 + $g*176 }}" x2="700" y2="{{ 24 + $g*176 }}" stroke="#f1f5f9"/>@endforeach
                <polyline points="{{ $tenantLine }}" fill="none" stroke="#6366f1" stroke-width="2.5"/>
            </svg>
            <div class="mt-1 flex justify-between text-[11px] text-slate-400">@foreach ($labels as $l)<span>{{ $l }}</span>@endforeach</div>
        </div>

        {{-- MRR trend --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-800">MRR Trend</h2>
                <span class="text-xs font-semibold text-emerald-600">৳{{ number_format($kpis['mrr'], 0) }} now</span>
            </div>
            <svg viewBox="0 0 700 220" class="mt-3 w-full" style="height:200px" preserveAspectRatio="none">
                @foreach ([0,0.25,0.5,0.75,1] as $g)<line x1="0" y1="{{ 24 + $g*176 }}" x2="700" y2="{{ 24 + $g*176 }}" stroke="#f1f5f9"/>@endforeach
                <polyline points="{{ $mrrLine }}" fill="none" stroke="#10b981" stroke-width="2.5"/>
            </svg>
            <div class="mt-1 flex justify-between text-[11px] text-slate-400">@foreach ($labels as $l)<span>{{ $l }}</span>@endforeach</div>
        </div>
    </div>

    {{-- Row: signups bars + plan distribution donut --}}
    <div class="mb-6 grid gap-4 lg:grid-cols-3">
        {{-- New signups per month --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-800">New Signups</h2>
            <div class="mt-4 flex h-40 items-end gap-2">
                @foreach ($bars as $b)
                    <div class="group flex flex-1 flex-col items-center justify-end gap-1.5">
                        <span class="text-[10px] font-semibold text-slate-400 opacity-0 group-hover:opacity-100">{{ $b['value'] }}</span>
                        <div class="w-full rounded-t bg-indigo-500/90 transition hover:bg-indigo-600" style="height: {{ max(2, $b['height']) }}%"></div>
                        <span class="text-[10px] text-slate-400">{{ $b['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Plan distribution --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Plan Distribution</h2>
            <div class="mt-3 flex items-center gap-4">
                <svg viewBox="0 0 120 120" class="h-32 w-32 shrink-0">
                    <g transform="rotate(-90 60 60)">
                        <circle cx="60" cy="60" r="54" fill="none" stroke="#f1f5f9" stroke-width="12"/>
                        @foreach ($planDonut['slices'] as $s)<circle cx="60" cy="60" r="54" fill="none" stroke="{{ $s['color'] }}" stroke-width="12" stroke-dasharray="{{ $s['dash'] }} {{ $s['gap'] }}" stroke-dashoffset="{{ $s['offset'] }}"/>@endforeach
                    </g>
                    <text x="60" y="58" text-anchor="middle" class="fill-slate-800 text-[14px] font-bold">{{ number_format($planDonut['total']) }}</text>
                    <text x="60" y="72" text-anchor="middle" class="fill-slate-400 text-[8px]">Subs</text>
                </svg>
                <div class="flex-1 space-y-1 text-xs">
                    @forelse ($planDonut['slices'] as $s)
                        <div class="flex items-center justify-between"><span class="flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full" style="background:{{ $s['color'] }}"></span>{{ $s['label'] }}</span><span class="tabular-nums text-slate-500">{{ $s['value'] }} ({{ $s['pct'] }}%)</span></div>
                    @empty
                        <div class="text-slate-400">No active subscriptions yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Recent tenants --}}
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
