@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('reports.index') }}" wire:navigate class="text-sm text-blue-600 hover:text-blue-800">← Reports</a><h1 class="text-xl font-bold text-slate-900">Courier Report</h1></div>
        <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export CSV</button>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Courier</th><th class="px-4 py-3 text-right">Shipments</th><th class="px-4 py-3 text-right">Delivered</th><th class="px-4 py-3 text-right">In Transit</th><th class="px-4 py-3 text-right">Returned</th><th class="px-4 py-3 text-right">Collected</th><th class="px-4 py-3 text-right">Charges</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $r->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->shipments_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-green-600">{{ $r->delivered_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-blue-600">{{ $r->transit_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-rose-600">{{ $r->returned_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $tk }}{{ number_format((float) $r->collected, 0) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-500">{{ $tk }}{{ number_format((float) $r->charges, 0) }}</td>
                    </tr>
                @empty<tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">No couriers/shipments yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
