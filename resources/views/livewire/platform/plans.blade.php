<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Plans</h1><p class="text-sm text-slate-500">Subscription packages you offer to tenants</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>New Plan</button>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($plans as $p)
            <div class="flex flex-col rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-start justify-between">
                    <div><div class="text-sm font-semibold text-slate-800">{{ $p->name }}</div><span class="mt-1 inline-block rounded-full px-2 py-0.5 text-[10px] font-medium {{ $p->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $p->is_active ? 'Active' : 'Hidden' }}</span></div>
                    <div class="text-right"><div class="text-2xl font-bold tabular-nums text-slate-900">৳{{ number_format($p->price, 0) }}</div><div class="text-[11px] text-slate-400">/ {{ $p->interval }}</div></div>
                </div>
                <div class="mt-3 space-y-1 text-xs text-slate-600">
                    <div>👥 {{ $p->max_users ? $p->max_users.' users' : 'Unlimited users' }}</div>
                    @forelse (($p->features ?? []) as $f)<div class="flex items-start gap-1.5"><span class="text-green-500">✓</span>{{ \App\Support\Features::label($f) }}</div>@empty<div class="text-slate-400">All modules</div>@endforelse
                </div>
                <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                    <span class="text-slate-400">{{ $p->subscriptions_count }} subscriber(s)</span>
                    <div class="flex gap-2"><button wire:click="edit({{ $p->id }})" class="font-semibold text-indigo-600 hover:text-indigo-700">Edit</button><button wire:click="delete({{ $p->id }})" wire:confirm="Delete this plan?" class="font-semibold text-red-500 hover:text-red-600">Delete</button></div>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-2xl bg-white py-16 text-center text-slate-400 ring-1 ring-slate-200">No plans yet. Create your first subscription package.</div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Plan</h3>
                <form wire:submit="save" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Plan Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-slate-500">Price (৳) *</label><input type="number" step="0.01" wire:model="price" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('price')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-xs font-medium text-slate-500">Interval</label><select wire:model="interval" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="monthly">Monthly</option><option value="yearly">Yearly</option></select></div>
                        <div><label class="block text-xs font-medium text-slate-500">Max Users (blank = ∞)</label><input type="number" min="1" wire:model="max_users" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-xs font-medium text-slate-500">Sort Order</label><input type="number" wire:model="sort_order" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Included modules</label>
                        <p class="mt-0.5 text-[11px] text-slate-400">Core modules (Dashboard, Orders, Products, Inventory, Customers, Settings) are always included.</p>
                        <div class="mt-2 grid grid-cols-2 gap-1.5">
                            @foreach ($allFeatures as $key => $label)
                                <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 hover:bg-slate-50">
                                    <input type="checkbox" value="{{ $key }}" wire:model="selectedFeatures" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300">Active (visible/sellable)</label>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
