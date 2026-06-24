@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Expenses — total {{ $tk }}{{ number_format($total, 0) }}</p></div>
        @can('finance.manage')<button wire:click="create" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">New Expense</button>@endcan
    </div>
    <x-finance-nav active="expenses" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4"><input type="search" wire:model.live.debounce.400ms="search" placeholder="Search category, payee…" class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Category</th><th class="px-4 py-3">Payee</th><th class="px-4 py-3">Description</th><th class="px-4 py-3 text-right">Amount</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($expenses as $e)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">{{ $e->transaction_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $e->category }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $e->payee ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $e->description ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium text-red-600">{{ $tk }}{{ number_format((float) $e->amount, 0) }}</td>
                        <td class="px-4 py-3 text-right">@can('finance.manage')<button wire:click="edit({{ $e->id }})" class="text-xs font-medium text-blue-600 hover:text-blue-800">Edit</button><button wire:click="delete({{ $e->id }})" wire:confirm="Delete this expense?" class="ml-2 text-xs font-medium text-red-600 hover:text-red-800">Delete</button>@endcan</td>
                    </tr>
                @empty<tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No expenses recorded.</td></tr>@endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $expenses->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Expense</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Category</label><input type="text" list="expCats" wire:model="category" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><datalist id="expCats"><option value="Rent"><option value="Salary"><option value="Marketing"><option value="Utilities"><option value="Packaging"><option value="Courier"><option value="Supplier Payment"></datalist>@error('category')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">Amount</label><input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Payee</label><input type="text" wire:model="payee" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Date</label><input type="date" wire:model="transaction_date" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('transaction_date')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Description</label><textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
