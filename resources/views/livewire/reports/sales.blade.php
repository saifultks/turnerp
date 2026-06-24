@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('reports.index') }}" wire:navigate class="text-sm text-blue-600 hover:text-blue-800">← Reports</a><h1 class="text-xl font-bold text-slate-900">Sales Report</h1></div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="date" wire:model.live="dateFrom" class="rounded-md border-slate-300 text-sm shadow-sm">
            <span class="text-slate-400">–</span>
            <input type="date" wire:model.live="dateTo" class="rounded-md border-slate-300 text-sm shadow-sm">
            <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export CSV</button>
        </div>
    </div>

    <div class="mb-5 grid grid-cols-3 gap-4">
        <x-stat-card label="Orders" :value="number_format($totals['orders'])" iconBg="bg-blue-500" iconPath="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        <x-stat-card label="Order Value" :value="$tk.number_format($totals['order_value'], 0)" iconBg="bg-slate-500" iconPath="M9 7h6m-6 4h6m-6 4h4M5 3h14a1 1 0 011 1v16l-3-2-2 2-2-2-2 2-2-2-3 2V4a1 1 0 011-1z" />
        <x-stat-card label="Delivered Revenue" :value="$tk.number_format($totals['revenue'], 0)" iconBg="bg-green-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3 text-right">Orders</th><th class="px-4 py-3 text-right">Order Value</th><th class="px-4 py-3 text-right">Delivered Revenue</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Carbon::parse($r['date'])->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r['orders'] }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-500">{{ $tk }}{{ number_format($r['order_value'], 0) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium text-green-600">{{ $tk }}{{ number_format($r['revenue'], 0) }}</td>
                    </tr>
                @empty<tr><td colspan="4" class="px-4 py-12 text-center text-slate-400">No data in range.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
