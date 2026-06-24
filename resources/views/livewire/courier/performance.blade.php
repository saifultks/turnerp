<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Courier Management</h1><p class="text-sm text-slate-500">Delivery performance by courier</p></div>
    <x-courier-nav active="performance" />

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Courier</th><th class="px-4 py-3 text-right">Shipments</th><th class="px-4 py-3 text-right">Delivered</th><th class="px-4 py-3 text-right">In Transit</th><th class="px-4 py-3 text-right">Returned</th><th class="px-4 py-3 text-right">Cancelled</th><th class="px-4 py-3 text-right">Success %</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    @php $pct = $r->shipments_count ? round($r->delivered / $r->shipments_count * 100, 1) : 0; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $r->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $r->shipments_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-green-600">{{ $r->delivered }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-blue-600">{{ $r->transit }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-rose-600">{{ $r->returned }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-red-600">{{ $r->cancelled }}</td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-2"><div class="h-1.5 w-16 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-green-500" style="width: {{ $pct }}%"></div></div><span class="tabular-nums font-medium text-slate-700">{{ $pct }}%</span></div>
                        </td>
                    </tr>
                @empty<tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">No courier data yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
