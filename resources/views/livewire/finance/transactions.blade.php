@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Income &amp; expense ledger</p></div>
        @can('finance.manage')<button wire:click="create" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">New Transaction</button>@endcan
    </div>
    <x-finance-nav active="transactions" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search category, reference…" class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <select wire:model.live="type" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Types</option>@foreach ($types as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">Reference</th><th class="px-4 py-3 text-right">Amount</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($transactions as $t)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">{{ $t->transaction_date->format('d M Y') }}</td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $t->type->color() }}">{{ $t->type->label() }}</span></td>
                        <td class="px-4 py-3 text-slate-700">{{ $t->category }}<div class="text-xs text-slate-400">{{ $t->description }}</div></td>
                        <td class="px-4 py-3 text-slate-500">{{ $t->reference ?? $t->payee ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium {{ $t->type->value === 'income' ? 'text-green-600' : 'text-red-600' }}">{{ $t->type->value === 'income' ? '+' : '−' }}{{ $tk }}{{ number_format((float) $t->amount, 0) }}</td>
                    </tr>
                @empty<tr><td colspan="5" class="px-4 py-12 text-center text-slate-400">No transactions yet.</td></tr>@endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $transactions->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Transaction</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Type</label><select wire:model="tType" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="income">Income</option><option value="expense">Expense</option></select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Amount</label><input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Category</label><input type="text" wire:model="category" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('category')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Reference / Payee</label><input type="text" wire:model="reference" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Date</label><input type="date" wire:model="transaction_date" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('transaction_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Description</label><textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
