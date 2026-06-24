<div class="p-4 sm:p-6">
    <x-purchases-nav active="payments" />

    @if (session('saved'))
        <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif

    {{-- KPI Cards --}}
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-5">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Payments to Vendors</p>
            <p class="mt-1 text-xl font-bold text-slate-800">{{ number_format($this->kpis['payments_count']) }}</p>
            <p class="mt-0.5 text-sm font-semibold text-green-600">৳{{ number_format($this->kpis['payments_total'], 0) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Receipts from Vendors</p>
            <p class="mt-1 text-xl font-bold text-slate-800">{{ number_format($this->kpis['receipts_count']) }}</p>
            <p class="mt-0.5 text-sm font-semibold text-purple-600">৳{{ number_format($this->kpis['receipts_total'], 0) }}</p>
        </div>
        <div class="col-span-2 rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200 sm:col-span-1">
            <p class="text-xs text-slate-500">Net Outflow (৳)</p>
            <p class="mt-1 text-xl font-bold {{ $this->kpis['net_outflow'] >= 0 ? 'text-red-600' : 'text-blue-600' }}">
                ৳{{ number_format(abs($this->kpis['net_outflow']), 0) }}
            </p>
            <p class="mt-0.5 text-xs text-slate-400">{{ $this->kpis['net_outflow'] >= 0 ? 'paid out' : 'net credit' }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Cash Paid</p>
            <p class="mt-1 text-xl font-bold text-slate-700">৳{{ number_format(
                \App\Models\PurchasePayment::where('type','payment')->where('method','cash')->sum('amount'), 0
            ) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Bank Transfer</p>
            <p class="mt-1 text-xl font-bold text-slate-700">৳{{ number_format(
                \App\Models\PurchasePayment::where('type','payment')->where('method','bank_transfer')->sum('amount'), 0
            ) }}</p>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <input wire:model.live.debounce="search" type="search" placeholder="Search vendor, PO#, reference…"
               class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-400 focus:ring-0 sm:w-52">

        <select wire:model.live="typeFilter" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
            <option value="">All Types</option>
            <option value="payment">Payments to Vendor</option>
            <option value="receipt">Receipts from Vendor</option>
        </select>

        <select wire:model.live="vendorFilter" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
            <option value="">All Vendors</option>
            @foreach ($this->vendors as $v)
                <option value="{{ $v->id }}">{{ $v->name }}</option>
            @endforeach
        </select>

        <select wire:model.live="methodFilter" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
            <option value="">All Methods</option>
            <option value="cash">Cash</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="mobile_banking">Mobile Banking</option>
            <option value="cheque">Cheque</option>
            <option value="other">Other</option>
        </select>

        <input wire:model.live="dateFrom" type="date" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
        <input wire:model.live="dateTo" type="date" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-left">Type</th>
                    <th class="px-4 py-3 text-left">Vendor</th>
                    <th class="px-4 py-3 text-left">PO #</th>
                    <th class="px-4 py-3 text-right">Amount (৳)</th>
                    <th class="px-4 py-3 text-left">Method</th>
                    <th class="px-4 py-3 text-left">Reference</th>
                    <th class="px-4 py-3 text-left">Notes</th>
                    <th class="px-4 py-3 text-center">Proof</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($this->payments as $payment)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">{{ $payment->paid_at->format('d M Y') }}</td>

                        <td class="px-4 py-3">
                            @if ($payment->type === 'receipt')
                                <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 px-2 py-0.5 text-xs font-semibold text-purple-700">
                                    ↙ Receipt
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-700">
                                    ↗ Payment
                                </span>
                            @endif
                        </td>

                        <td class="px-4 py-3 font-medium text-slate-800">{{ $payment->vendor->name }}</td>

                        <td class="px-4 py-3 font-mono text-blue-600">
                            @if ($payment->purchase)
                                <a href="{{ route('purchases.index') }}" wire:navigate>{{ $payment->purchase->purchase_number }}</a>
                            @else
                                <span class="text-slate-300">—</span>
                            @endif
                        </td>

                        <td class="px-4 py-3 text-right font-semibold {{ $payment->type === 'receipt' ? 'text-purple-700' : 'text-green-700' }}">
                            {{ $payment->type === 'receipt' ? '+' : '' }}{{ number_format($payment->amount, 2) }}
                        </td>

                        <td class="px-4 py-3">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $payment->methodBadge() }}">
                                {{ $payment->methodLabel() }}
                            </span>
                        </td>

                        <td class="px-4 py-3 text-slate-500">{{ $payment->reference ?? '—' }}</td>
                        <td class="px-4 py-3 max-w-xs truncate text-slate-500">{{ $payment->notes ?? '—' }}</td>

                        <td class="px-4 py-3 text-center">
                            @if ($payment->proof)
                                <a href="{{ Storage::url($payment->proof) }}" target="_blank"
                                   class="inline-flex items-center gap-1 rounded px-2 py-1 text-xs font-medium text-blue-600 hover:bg-blue-50 hover:underline">
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                    View
                                </a>
                            @else
                                <span class="text-xs text-slate-300">—</span>
                            @endif
                        </td>

                        <td class="px-4 py-3">
                            <button wire:click="delete({{ $payment->id }})"
                                    wire:confirm="Delete this {{ $payment->type === 'receipt' ? 'receipt' : 'payment' }} record?"
                                    class="rounded p-1 text-slate-300 hover:text-red-500">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="py-12 text-center text-sm text-slate-400">No records found.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $this->payments->links() }}</div>
    </div>
</div>
