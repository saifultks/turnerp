@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Reports</h1><p class="text-sm text-slate-500">Returns &amp; exchange report</p></div>
        <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export CSV</button>
    </div>
    <x-reports-nav active="returns" />

    <div class="mb-5 grid grid-cols-3 gap-4">
        <x-stat-card label="Total Returns" :value="number_format($totalReturns)" iconBg="bg-rose-500" iconPath="M4 4v5h5M4 9a8 8 0 1116 0" />
        <x-stat-card label="Total Exchanges" :value="number_format($totalExchanges)" iconBg="bg-purple-500" iconPath="M8 7h12m0 0l-4-4m4 4l-4 4M16 17H4m0 0l4 4m-4-4l4-4" />
        <x-stat-card label="Refunds Paid" :value="$money($refunds)" iconBg="bg-red-500" iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white ring-1 ring-slate-200">
            <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-700">By Status</div>
            <table class="min-w-full text-sm"><thead class="text-left text-[11px] uppercase text-slate-400"><tr><th class="px-4 py-2">Status</th><th class="px-4 py-2 text-right">Returns</th><th class="px-4 py-2 text-right">Exchanges</th></tr></thead>
                <tbody class="divide-y divide-slate-100">@foreach ($statuses as $s)<tr><td class="px-4 py-2 text-slate-700">{{ $s['label'] }}</td><td class="px-4 py-2 text-right tabular-nums">{{ $s['returns'] }}</td><td class="px-4 py-2 text-right tabular-nums">{{ $s['exchanges'] }}</td></tr>@endforeach</tbody>
            </table>
        </div>
        <div class="rounded-xl bg-white ring-1 ring-slate-200">
            <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-700">Top Return Reasons</div>
            <table class="min-w-full text-sm"><tbody class="divide-y divide-slate-100">
                @forelse ($reasons as $r)<tr><td class="px-4 py-2 text-slate-700">{{ $r['reason'] }}</td><td class="px-4 py-2 text-right tabular-nums text-slate-600">{{ $r['count'] }}</td></tr>
                @empty<tr><td class="px-4 py-6 text-center text-slate-400">No returns yet.</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
</div>
