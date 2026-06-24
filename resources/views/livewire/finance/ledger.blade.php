@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Accounts {{ $kind === 'Receivable' ? 'receivable' : 'payable' }} &amp; aging</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add {{ $kind }}</button>
    </div>
    <x-finance-nav :active="$active" />

    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-3">
        <x-stat-card label="Total Outstanding" :value="$money($outstanding)" iconBg="bg-amber-500" iconPath="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m3-4a3 3 0 116 0v6a2 2 0 002 2h2a2 2 0 002-2v-6a3 3 0 00-3-3h-8z" />
        <x-stat-card label="Overdue" :value="$money($overdue)" iconBg="bg-red-500" iconPath="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="90+ Days" :value="$money($buckets['90+'])" iconBg="bg-slate-500" iconPath="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
    </div>

    {{-- Aging bar --}}
    <div class="mb-5 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="text-base font-semibold text-slate-800">Aging Summary</h2>
        <div class="mt-3 grid grid-cols-2 gap-4 sm:grid-cols-4">
            @php $agTotal = max(1, array_sum($buckets)); @endphp
            @foreach (['0-30' => '0-30 Days', '31-60' => '31-60 Days', '61-90' => '61-90 Days', '90+' => '90+ Days'] as $k => $label)
                <div class="rounded-xl bg-slate-50 p-3">
                    <div class="text-xs text-slate-500">{{ $label }}</div>
                    <div class="mt-1 text-lg font-bold tabular-nums text-slate-800">{{ $money($buckets[$k]) }}</div>
                    <div class="text-[11px] text-slate-400">{{ round($buckets[$k] / $agTotal * 100, 1) }}%</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <h2 class="text-base font-semibold text-slate-800">{{ $kind === 'Receivable' ? 'Receivables' : 'Payables' }}</h2>
            <select wire:model.live="statusFilter" class="rounded-lg border-slate-200 py-1 text-xs"><option value="">All Status</option><option value="pending">Pending</option><option value="partial">Partial</option><option value="paid">Paid</option></select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                    <tr><th class="px-4 py-2.5">{{ $partyLabel }}</th><th class="px-4 py-2.5">Reference</th><th class="px-4 py-2.5">Due Date</th><th class="px-4 py-2.5 text-right">Amount</th><th class="px-4 py-2.5 text-right">Paid</th><th class="px-4 py-2.5 text-right">Outstanding</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $r)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $r->party }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $r->reference ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 {{ $r->due_date && $r->due_date->isPast() && $r->status !== 'paid' ? 'text-red-600' : 'text-slate-500' }}">{{ $r->due_date?->format('M j, Y') ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ $money($r->amount) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-500">{{ $money($r->paid_amount) }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-slate-800">{{ $money($r->outstanding) }}</td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $r->status === 'paid' ? 'bg-green-100 text-green-700' : ($r->status === 'partial' ? 'bg-amber-100 text-amber-700' : 'bg-slate-100 text-slate-600') }}">{{ ucfirst($r->status) }}</span></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                @if ($r->status !== 'paid')<button wire:click="markPaid({{ $r->id }})" class="text-xs font-semibold text-green-600 hover:text-green-700">Mark Paid</button>@endif
                                <button wire:click="edit({{ $r->id }})" class="ml-2 text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button>
                                <button wire:click="delete({{ $r->id }})" wire:confirm="Delete this record?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No {{ strtolower($kind) }}s recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $rows->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Add' }} {{ $kind }}</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">{{ $partyLabel }} *</label><input type="text" wire:model="party" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('party')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Reference</label><input type="text" wire:model="reference" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Amount *</label><input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">Paid Amount</label><input type="number" step="0.01" wire:model="paid_amount" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Invoice Date</label><input type="date" wire:model="invoice_date" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Due Date</label><input type="date" wire:model="due_date" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Notes</label><textarea wire:model="notes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
