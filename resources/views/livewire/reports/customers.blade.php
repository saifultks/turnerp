@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Reports</h1><p class="text-sm text-slate-500">Customer report</p></div>
        <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export CSV</button>
    </div>
    <x-reports-nav active="customers" />

    <div class="mb-5 grid grid-cols-3 gap-4">
        <x-stat-card label="Total Customers" :value="number_format($totals['customers'])" iconBg="bg-blue-500" iconPath="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0" />
        <x-stat-card label="Repeat Customers" :value="number_format($totals['repeat'])" iconBg="bg-green-500" iconPath="M3 17l6-6 4 4 8-8" />
        <x-stat-card label="Total Spent" :value="$money($totals['spent'])" iconBg="bg-amber-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Code</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Type</th><th class="px-4 py-3 text-right">Orders</th><th class="px-4 py-3 text-right">Total Spent</th><th class="px-4 py-3">Last Order</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">#{{ $c->code }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $c->name }}</td>
                        <td class="px-4 py-3 capitalize text-slate-600">{{ $c->type }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $c->orders_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-green-600">{{ $money($c->spent ?? 0) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $c->last_order ? \Illuminate\Support\Carbon::parse($c->last_order)->format('d M Y') : '—' }}</td>
                    </tr>
                @empty<tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No customers.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
