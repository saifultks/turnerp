<div>
    <div class="mb-1"><h1 class="text-xl font-bold text-slate-900">Inventory</h1><p class="text-sm text-slate-500">Physical stock count — set the counted quantity per variant</p></div>
    <x-inventory-nav active="taking" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <form wire:submit="submit">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-3 ring-1 ring-slate-200">
            <div class="flex items-center gap-3">
                <label class="text-sm font-medium text-slate-700">Warehouse</label>
                <select wire:model.live="warehouseId" class="rounded-md border-slate-300 text-sm shadow-sm">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search product…" class="w-56 rounded-md border-slate-300 text-sm shadow-sm">
            </div>
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Submit Count</button>
        </div>

        <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Product / Variant</th><th class="px-4 py-3">SKU</th><th class="px-4 py-3 text-right">System Qty</th><th class="px-4 py-3 text-right">Counted</th><th class="px-4 py-3 text-right">Diff</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($variants as $v)
                        @php $sys = (int) $v->stocks->where('warehouse_id', $warehouseId)->sum('quantity'); $cnt = (int) ($counted[$v->id] ?? $sys); $diff = $cnt - $sys; @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><div class="font-medium text-slate-800">{{ $v->product->name }}</div><div class="text-xs text-slate-400">{{ $v->label() }}</div></td>
                            <td class="px-4 py-3 text-slate-400">{{ $v->sku ?? '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ $sys }}</td>
                            <td class="px-4 py-3 text-right"><input type="number" min="0" wire:model="counted.{{ $v->id }}" class="w-24 rounded-md border-slate-300 text-right text-sm shadow-sm"></td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium {{ $diff === 0 ? 'text-slate-400' : ($diff > 0 ? 'text-green-600' : 'text-red-600') }}">{{ $diff > 0 ? '+' : '' }}{{ $diff }}</td>
                        </tr>
                    @empty<tr><td colspan="5" class="px-4 py-12 text-center text-slate-400">No variants found.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
    </form>
</div>
