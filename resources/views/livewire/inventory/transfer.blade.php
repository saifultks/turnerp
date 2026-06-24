<div>
    <div class="mb-1"><h1 class="text-xl font-bold text-slate-900">Inventory</h1><p class="text-sm text-slate-500">Move stock between warehouses</p></div>
    <x-inventory-nav active="transfer" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4 flex items-center justify-between gap-3">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search product…" class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        @can('inventory.manage')<button wire:click="openModal" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">New Transfer</button>@endcan
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Product / Variant</th><th class="px-4 py-3">Warehouse</th><th class="px-4 py-3">Direction</th><th class="px-4 py-3 text-right">Qty</th><th class="px-4 py-3">By</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($movements as $m)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">{{ $m->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $m->variant?->product?->name }} <span class="text-slate-400">· {{ $m->variant?->label() }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $m->warehouse?->name }}</td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $m->type->color() }}">{{ $m->type->label() }}</span></td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium {{ $m->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $m->user?->name ?? '—' }}</td>
                    </tr>
                @empty<tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No transfers yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $movements->links() }}</div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Transfer</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Variant</label><select wire:model="variantId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($variants as $v)<option value="{{ $v->id }}">{{ $v->product->name }} — {{ $v->label() }}</option>@endforeach</select>@error('variantId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">From</label><select wire:model="fromId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
                        <div><label class="block text-sm font-medium text-slate-700">To</label><select wire:model="toId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>@error('toId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Quantity</label><input type="number" min="1" wire:model="qty" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('qty')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @error('quantity')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @error('warehouse')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Transfer</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
