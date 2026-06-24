@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Bank &amp; cash accounts</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add Account</button>
    </div>
    <x-finance-nav active="bank-accounts" />

    <div class="mb-5 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 p-5 text-white">
        <div class="text-sm text-blue-100">Total Balance (Active Accounts)</div>
        <div class="text-3xl font-bold tabular-nums">{{ $money($total) }}</div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($accounts as $a)
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-start justify-between">
                    <div>
                        <div class="text-sm font-semibold text-slate-800">{{ $a->name }}</div>
                        <div class="text-xs text-slate-400">{{ $a->typeLabel() }}{{ $a->account_number ? ' · '.$a->account_number : '' }}</div>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $a->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $a->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
                <div class="mt-4 text-2xl font-bold tabular-nums text-slate-900">{{ $money($a->current_balance) }}</div>
                @if ($a->branch)<div class="text-xs text-slate-400">{{ $a->branch }}</div>@endif
                <div class="mt-4 flex gap-2 border-t border-slate-100 pt-3">
                    <button wire:click="edit({{ $a->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button>
                    <button wire:click="delete({{ $a->id }})" wire:confirm="Delete this account?" class="text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl bg-white py-16 text-center text-slate-400 ring-1 ring-slate-200">No accounts yet. Add your first bank or cash account.</div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Add' }} Account</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Type</label><select wire:model="type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="bank">Bank</option><option value="cash">Cash</option><option value="mobile">Mobile Banking</option></select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Account No.</label><input type="text" wire:model="account_number" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Branch</label><input type="text" wire:model="branch" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Opening Balance</label><input type="number" step="0.01" wire:model="opening_balance" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Current Balance</label><input type="number" step="0.01" wire:model="current_balance" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div class="flex items-end"><label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300">Active</label></div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
