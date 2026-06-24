<div>
    <div class="mb-1"><h1 class="text-xl font-bold text-slate-900">Inventory</h1><p class="text-sm text-slate-500">Flat stock list — every variant across warehouses</p></div>
    <x-inventory-nav active="stock-list" />

    @if (session('saved'))
        <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-1 flex-wrap items-center gap-2">
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search product, SKU, size…"
                   class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <select wire:model.live="warehouse" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All warehouses (total)</option>
                @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
            </select>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model.live="lowStockOnly" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                Low stock only
            </label>
        </div>
        <a href="{{ route('inventory.history') }}" wire:navigate class="rounded-md bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Stock History</a>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Product</th>
                    <th class="px-4 py-3">Variant</th>
                    <th class="px-4 py-3">SKU</th>
                    <th class="px-4 py-3 text-right">{{ $warehouse ? 'In warehouse' : 'Stock' }}</th>
                    <th class="px-4 py-3 text-right">Total</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    @php $v = $row['variant']; @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $v->product->name }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $v->label() }}</td>
                        <td class="px-4 py-3 text-slate-400">{{ $v->sku ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $row['whQty'] === null ? '—' : $row['whQty'] }}</td>
                        <td class="px-4 py-3 text-right">
                            <span class="tabular-nums font-medium {{ $row['total'] <= 0 ? 'text-red-600' : ($row['low'] ? 'text-amber-600' : 'text-slate-700') }}">{{ $row['total'] }}</span>
                            @if ($row['total'] <= 0)
                                <span class="ml-1 rounded-full bg-red-100 px-1.5 py-0.5 text-[10px] font-medium text-red-700">Out</span>
                            @elseif ($row['low'])
                                <span class="ml-1 rounded-full bg-amber-100 px-1.5 py-0.5 text-[10px] font-medium text-amber-700">Low</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right">
                            @can('inventory.manage')
                                <div class="flex justify-end gap-1.5 text-xs font-medium">
                                    <button wire:click="openOp({{ $v->id }}, 'in')" class="rounded bg-green-50 px-2 py-1 text-green-700 hover:bg-green-100">In</button>
                                    <button wire:click="openOp({{ $v->id }}, 'out')" class="rounded bg-red-50 px-2 py-1 text-red-700 hover:bg-red-100">Out</button>
                                    <button wire:click="openOp({{ $v->id }}, 'adjust')" class="rounded bg-amber-50 px-2 py-1 text-amber-700 hover:bg-amber-100">Adjust</button>
                                    <button wire:click="openTransfer({{ $v->id }})" class="rounded bg-slate-100 px-2 py-1 text-slate-600 hover:bg-slate-200">Transfer</button>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No variants found. Add products with variants first.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $variants->links() }}</div>

    {{-- Stock operation modal --}}
    @if ($showOpModal)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ ucfirst($opType) === 'In' ? 'Stock In' : ($opType === 'out' ? 'Stock Out' : 'Adjust Stock') }}</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $opVariantLabel }}</p>
                <form wire:submit="saveOp" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Warehouse</label>
                        <select wire:model="opWarehouse" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                        </select>
                        @error('opWarehouse') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">{{ $opType === 'adjust' ? 'New quantity' : 'Quantity' }}</label>
                        <input type="number" wire:model="opQty" min="0" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('opQty') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Note</label>
                        <input type="text" wire:model="opNote" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showOpModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Transfer modal --}}
    @if ($showTransferModal)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Transfer Stock</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $trVariantLabel }}</p>
                <form wire:submit="saveTransfer" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">From</label>
                            <select wire:model="trFrom" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">To</label>
                            <select wire:model="trTo" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                <option value="">Select…</option>
                                @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                            </select>
                            @error('trTo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Quantity</label>
                        <input type="number" wire:model="trQty" min="1" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('trQty') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('quantity') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        @error('warehouse') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Note</label>
                        <input type="text" wire:model="trNote" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showTransferModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Transfer</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
