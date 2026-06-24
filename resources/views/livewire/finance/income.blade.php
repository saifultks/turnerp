@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Income records</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add Income</button>
    </div>
    <x-finance-nav active="income" />

    <div class="mb-5 grid grid-cols-2 gap-4">
        <x-stat-card label="Total Income" :value="$money($total)" iconBg="bg-green-500" iconPath="M12 4v16m0-16l-4 4m4-4l4 4" />
        <x-stat-card label="This Month" :value="$money($thisMonth)" iconBg="bg-blue-500" iconPath="M8 7V3m8 4V3M3 11h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z" />
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="border-b border-slate-100 px-5 py-3"><input type="search" wire:model.live.debounce.300ms="search" placeholder="Search category or payee…" class="w-full max-w-xs rounded-lg border-slate-200 text-sm"></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Date</th><th class="px-4 py-2.5">Txn No</th><th class="px-4 py-2.5">Category</th><th class="px-4 py-2.5">Source</th><th class="px-4 py-2.5 text-right">Amount</th><th class="px-4 py-2.5 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($income as $t)
                        <tr class="hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $t->transaction_date->format('M j, Y') }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-600">{{ $t->txn_no ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-slate-700">{{ $t->category ?? '—' }}<div class="text-xs text-slate-400">{{ $t->description }}</div></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $t->payee ?? '—' }}</td>
                            <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-green-600">+{{ $money($t->amount) }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right"><button wire:click="edit({{ $t->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button><button wire:click="delete({{ $t->id }})" wire:confirm="Delete this income?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No income recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $income->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Add' }} Income</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Category *</label><input type="text" wire:model="category" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('category')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">Amount *</label><input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">Source / Payee</label><input type="text" wire:model="payee" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Date *</label><input type="date" wire:model="transaction_date" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Description</label><textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
