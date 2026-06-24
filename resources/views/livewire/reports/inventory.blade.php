@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('reports.index') }}" wire:navigate class="text-sm text-blue-600 hover:text-blue-800">← Reports</a><h1 class="text-xl font-bold text-slate-900">Inventory Report <span class="text-sm font-normal text-slate-400">· stock value {{ $tk }}{{ number_format($totalValue, 0) }}</span></h1></div>
        <div class="flex items-center gap-2">
            <select wire:model.live="filter" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="all">All</option><option value="low">Low Stock</option><option value="out">Out of Stock</option></select>
            <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export CSV</button>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Product</th><th class="px-4 py-3">Variant</th><th class="px-4 py-3">SKU</th><th class="px-4 py-3 text-right">Stock</th><th class="px-4 py-3 text-right">Value</th><th class="px-4 py-3">Status</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $r['product'] }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $r['variant'] }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $r['sku'] ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums {{ $r['state'] === 'out' ? 'text-red-600' : ($r['state'] === 'low' ? 'text-amber-600' : 'text-green-600') }}">{{ $r['qty'] }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ $tk }}{{ number_format($r['value'], 0) }}</td>
                        <td class="px-4 py-3">@if($r['state']==='out')<span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-medium text-red-700">Out</span>@elseif($r['state']==='low')<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-700">Low</span>@else<span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700">OK</span>@endif</td>
                    </tr>
                @empty<tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No data.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
