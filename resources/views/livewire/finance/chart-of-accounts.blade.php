<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Chart of Accounts</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add Account</button>
    </div>
    <x-finance-nav active="chart-of-accounts" />

    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-5">
        @foreach (['asset' => 'Assets', 'liability' => 'Liabilities', 'equity' => 'Equity', 'income' => 'Income', 'expense' => 'Expense'] as $t => $label)
            <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                <div class="text-xs text-slate-500">{{ $label }}</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-slate-800">{{ $counts[$t] ?? 0 }}</div>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
            <h2 class="text-base font-semibold text-slate-800">Accounts</h2>
            <select wire:model.live="typeFilter" class="rounded-lg border-slate-200 py-1 text-xs"><option value="">All Types</option><option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="income">Income</option><option value="expense">Expense</option></select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Code</th><th class="px-4 py-2.5">Account Name</th><th class="px-4 py-2.5">Type</th><th class="px-4 py-2.5">Description</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($accounts as $a)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-mono text-xs text-slate-500">{{ $a->code ?? '—' }}</td>
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $a->name }}</td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $a->typeColor() }}">{{ ucfirst($a->type) }}</span></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $a->description ?? '—' }}</td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $a->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $a->is_active ? 'Active' : 'Inactive' }}</span></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right"><button wire:click="edit({{ $a->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button><button wire:click="delete({{ $a->id }})" wire:confirm="Delete this account?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No accounts defined yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Add' }} Account</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Code</label><input type="text" wire:model="code" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" placeholder="1001"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Type</label><select wire:model="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="asset">Asset</option><option value="liability">Liability</option><option value="equity">Equity</option><option value="income">Income</option><option value="expense">Expense</option></select></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Account Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Description</label><textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300">Active</label>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
