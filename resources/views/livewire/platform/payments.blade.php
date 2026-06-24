<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Payments</h1><p class="text-sm text-slate-500">Invoices &amp; subscription payments across all tenants</p></div>

    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3">
        <x-stat-card label="Total Collected" :value="'৳'.number_format($collected, 0)" iconBg="bg-emerald-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Pending" :value="number_format($pending)" iconBg="bg-amber-500" iconPath="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <h2 class="text-base font-semibold text-slate-800">Invoices</h2>
            <select wire:model.live="status" class="rounded-lg border-slate-200 py-1 text-xs"><option value="">All</option><option value="pending">Pending</option><option value="paid">Paid</option><option value="failed">Failed</option><option value="cancelled">Cancelled</option></select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Invoice</th><th class="px-4 py-2.5">Tenant</th><th class="px-4 py-2.5">Plan</th><th class="px-4 py-2.5 text-right">Amount</th><th class="px-4 py-2.5">Method</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Date</th><th class="px-4 py-2.5 text-right">Action</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $inv->number }}@if($inv->payment_note)<div class="text-[11px] text-slate-400">Ref: {{ $inv->payment_note }}</div>@endif</td>
                            <td class="px-4 py-2.5 text-slate-600">{{ $inv->company?->name ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $inv->plan?->name ?? '—' }} · {{ $inv->months }}m</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">৳{{ number_format($inv->amount, 0) }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ ucfirst($inv->gateway) }}</td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ ['paid'=>'bg-green-100 text-green-700','pending'=>'bg-amber-100 text-amber-700','failed'=>'bg-red-100 text-red-700','cancelled'=>'bg-slate-100 text-slate-500'][$inv->status] ?? 'bg-slate-100 text-slate-500' }}">{{ ucfirst($inv->status) }}</span></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $inv->created_at->format('M j, Y') }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                @if ($inv->status === 'pending')
                                    <button wire:click="markPaid({{ $inv->id }})" wire:confirm="Mark this invoice as paid and extend the subscription?" class="text-xs font-semibold text-green-600 hover:text-green-700">Mark Paid</button>
                                @else
                                    <span class="text-xs text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $invoices->links() }}</div>
    </div>
</div>
