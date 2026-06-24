@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $cell = function ($q) {
        if ($q === null) return ['–', 'text-slate-300'];
        if ($q <= 0) return [$q, 'text-red-600 bg-red-50'];
        if ($q <= 3) return [$q, 'text-amber-600 bg-amber-50'];
        return [$q, 'text-green-600 bg-green-50'];
    };
    $badge = ['in' => ['In Stock', 'bg-green-100 text-green-800'], 'low' => ['Low Stock', 'bg-amber-100 text-amber-800'], 'out' => ['Out of Stock', 'bg-red-100 text-red-700']];
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Inventory Overview</h1><p class="text-sm text-slate-500">Track and manage your stock across all warehouses</p></div>
        <div class="flex flex-wrap items-center gap-2">
            @can('inventory.manage')
                <button wire:click="openAdjust" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Adjust Stock</button>
                <button wire:click="openTransfer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Stock Transfer</button>
                <button wire:click="$set('showImport', true)" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Import</button>
            @endcan
            @can('products.manage')
                <a href="{{ route('products.create') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add New Product</a>
            @endcan
        </div>
    </div>

    <x-inventory-nav active="index" />

    {{-- KPI cards --}}
    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-blue-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></span><div><div class="text-sm text-slate-500">Total Products</div><div class="text-2xl font-bold text-slate-900">{{ number_format($kpis['products']) }}</div><div class="text-[11px] text-slate-400">Active SKUs</div></div></div></div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-green-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10a1 1 0 001 1h14a1 1 0 001-1V7M4 7l8 4 8-4M4 7l8-4 8 4"/></svg></span><div><div class="text-sm text-slate-500">Total Stock</div><div class="text-2xl font-bold text-slate-900">{{ number_format($kpis['units']) }}</div><div class="text-[11px] text-slate-400">Total Units</div></div></div></div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5 19h14a2 2 0 001.7-3L13.7 4a2 2 0 00-3.4 0L3.3 16A2 2 0 005 19z"/></svg></span><div><div class="text-sm text-slate-500">Low Stock Variants</div><div class="text-2xl font-bold text-slate-900">{{ $kpis['low'] }}</div><div class="text-[11px] text-slate-400">Need Attention</div></div></div></div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-red-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></span><div><div class="text-sm text-slate-500">Out of Stock</div><div class="text-2xl font-bold text-slate-900">{{ $kpis['out'] }}</div><div class="text-[11px] text-slate-400">Variants</div></div></div></div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200"><div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-violet-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span><div><div class="text-sm text-slate-500">Stock Value</div><div class="text-xl font-bold text-slate-900">{{ $tk }}{{ number_format($kpis['value'], 0) }}</div><div class="text-[11px] text-slate-400">At cost</div></div></div></div>
    </div>

    <div class="flex flex-col gap-5 xl:flex-row">
        <div class="min-w-0 flex-1">
            {{-- Toolbar --}}
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search product, SKU…" class="min-w-44 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <select wire:model.live="category" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Categories</option>@foreach ($categories as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                <select wire:model.live="brand" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Brands</option>@foreach ($brands as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                <select wire:model.live="warehouse" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Warehouses</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
                <button wire:click="resetFilters" class="rounded-md bg-slate-100 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200">Reset</button>
            </div>

            {{-- Tabs --}}
            <div class="mb-3 flex gap-2">
                @foreach (['all' => 'All Products', 'low' => 'Low Stock', 'out' => 'Out of Stock'] as $key => $label)
                    <button wire:click="setTab('{{ $key }}')" class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium {{ $tab === $key ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                        {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $tab === $key ? 'bg-blue-500' : 'bg-slate-100 text-slate-500' }}">{{ $tabCounts[$key] }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Size matrix table --}}
            <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-3 text-left">Product / SKU</th>
                                <th class="px-3 py-3 text-left">Category</th>
                                @if ($sizeMatrix)<th class="px-3 py-3 text-center" colspan="{{ count($sizes) }}">Sizes (Units)</th>@endif
                                <th class="px-3 py-3 text-right">{{ $sizeMatrix ? 'Total' : 'Stock' }}</th>
                                <th class="px-3 py-3 text-left">Status</th>
                                <th class="px-3 py-3 text-right">Action</th>
                            </tr>
                            @if ($sizeMatrix)
                            <tr class="text-[11px]">
                                <th></th><th></th>
                                @foreach ($sizes as $s)<th class="px-2 py-1 text-center text-slate-400">{{ $s }}</th>@endforeach
                                <th></th><th></th><th></th>
                            </tr>
                            @endif
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rows as $row)
                                @php $p = $row['product']; $b = $badge[$row['state']]; @endphp
                                <tr class="hover:bg-slate-50 {{ $selectedId === $p->id ? 'bg-blue-50/50' : '' }}">
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100">
                                                @if ($p->image_path)<img src="{{ Storage::url($p->image_path) }}" class="h-full w-full object-cover">@else<svg class="h-4 w-4 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>@endif
                                            </div>
                                            <div><button wire:click="selectProduct({{ $p->id }})" class="font-medium text-slate-800 hover:text-blue-600">{{ $p->name }}</button><div class="text-xs text-slate-400">{{ $p->sku ?? '—' }}</div></div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3"><div class="text-slate-700">{{ $p->category?->name ?? '—' }}</div><div class="text-xs text-slate-400">{{ $p->brand?->name }}</div></td>
                                    @if ($sizeMatrix)
                                        @foreach ($sizes as $s)
                                            @php [$val, $cls] = $cell($row['sizes'][$s]); @endphp
                                            <td class="px-2 py-3 text-center"><span class="inline-flex min-w-7 justify-center rounded-md px-1.5 py-0.5 text-xs font-semibold {{ $cls }}">{{ $val }}</span></td>
                                        @endforeach
                                    @endif
                                    <td class="px-3 py-3 text-right font-semibold tabular-nums text-slate-800">{{ $row['total'] }}</td>
                                    <td class="px-3 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $b[1] }}">{{ $b[0] }}</span></td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center justify-end gap-1 text-slate-400">
                                            <button wire:click="selectProduct({{ $p->id }})" title="View" class="rounded p-1 hover:bg-slate-100 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg></button>
                                            @can('inventory.manage')<button wire:click="openAdjust({{ $p->id }})" title="Adjust" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z"/></svg></button>@endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ ($sizeMatrix ? count($sizes) : 0) + 5 }}" class="px-4 py-12 text-center text-slate-400">No products found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500"><span>Show</span><select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>10</option><option>25</option><option>50</option></select></div>
                    <div>{{ $rows->links() }}</div>
                </div>
            </div>

            {{-- Legend --}}
            <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-green-500"></span>High Stock</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>Low Stock</span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-red-500"></span>Out of Stock</span>
            </div>
        </div>

        {{-- Drawer --}}
        @if ($selected)
            <aside class="w-full shrink-0 xl:w-96" x-data="{ tab: @entangle('drawerTab') }">
                <div class="rounded-xl bg-white ring-1 ring-slate-200">
                    <div class="flex items-start justify-between border-b border-slate-100 p-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-lg bg-slate-100">
                                @if ($selected->image_path)<img src="{{ Storage::url($selected->image_path) }}" class="h-full w-full object-cover">@else<svg class="h-6 w-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>@endif
                            </div>
                            <div>
                                @php $sb = $badge[$this->state($selectedBreakdown['total'], $selected->low_stock_threshold)]; @endphp
                                <div class="flex items-center gap-2"><h2 class="text-base font-bold text-slate-900">{{ $selected->name }}</h2><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $sb[1] }}">{{ $sb[0] }}</span></div>
                                <div class="text-xs text-slate-400">SKU: {{ $selected->sku ?? '—' }}</div>
                            </div>
                        </div>
                        <button wire:click="closeDrawer" class="rounded p-1 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <div class="flex gap-0.5 overflow-x-auto border-b border-slate-100 px-2">
                        @foreach (['overview' => 'Overview', 'size' => 'Size Stock', 'warehouse' => 'Warehouse Stock', 'history' => 'History'] as $key => $label)
                            <button @click="tab='{{ $key }}'" :class="tab==='{{ $key }}' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'" class="whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-medium">{{ $label }}</button>
                        @endforeach
                    </div>

                    <div class="max-h-[65vh] overflow-y-auto p-4">
                        {{-- Overview / Size --}}
                        <div x-show="tab==='overview' || tab==='size'">
                            <div class="grid grid-cols-2 gap-3">
                                <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-400">Total Stock</div><div class="text-lg font-bold text-slate-800">{{ $selectedBreakdown['total'] }} <span class="text-xs font-normal text-slate-400">Units</span></div></div>
                                <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-400">Selling Price</div><div class="text-lg font-bold text-slate-800">{{ $tk }}{{ number_format((float) $selected->selling_price, 0) }}</div></div>
                            </div>
                            <h3 class="mt-4 text-[11px] font-semibold uppercase tracking-wide text-slate-400">Size Breakdown</h3>
                            <table class="mt-2 min-w-full text-sm">
                                <thead class="text-left text-[11px] uppercase text-slate-400"><tr><th class="py-1">Size</th><th class="py-1 text-right">Stock</th><th class="py-1 text-right">Status</th></tr></thead>
                                <tbody>
                                    @foreach ($selectedBreakdown['sizeRows'] as $sr)
                                        @php $srb = $badge[$sr['state']]; @endphp
                                        <tr class="border-t border-slate-100"><td class="py-1.5 text-slate-700">{{ $sr['label'] }}</td><td class="py-1.5 text-right tabular-nums {{ $sr['state'] === 'out' ? 'text-red-600' : ($sr['state'] === 'low' ? 'text-amber-600' : 'text-green-600') }}">{{ $sr['qty'] }}</td><td class="py-1.5 text-right"><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $srb[1] }}">{{ $srb[0] }}</span></td></tr>
                                    @endforeach
                                    <tr class="border-t border-slate-200 font-semibold"><td class="py-1.5 text-slate-700">Total</td><td class="py-1.5 text-right tabular-nums">{{ $selectedBreakdown['total'] }}</td><td></td></tr>
                                </tbody>
                            </table>
                        </div>

                        {{-- Warehouse --}}
                        <div x-show="tab==='warehouse'" x-cloak>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Warehouse Breakdown</h3>
                            <div class="mt-2 overflow-x-auto">
                                <table class="min-w-full text-sm">
                                    <thead class="text-[11px] uppercase text-slate-400"><tr><th class="py-1 text-left">Warehouse</th>@foreach ($sizes as $s)<th class="py-1 text-center">{{ $s }}</th>@endforeach<th class="py-1 text-right">Total</th></tr></thead>
                                    <tbody>
                                        @forelse ($selectedBreakdown['whRows'] as $wr)
                                            <tr class="border-t border-slate-100"><td class="py-1.5 text-slate-700">{{ $wr['name'] }}</td>@foreach ($sizes as $s)<td class="py-1.5 text-center tabular-nums text-slate-600">{{ $wr['sizes'][$s] ?: '—' }}</td>@endforeach<td class="py-1.5 text-right font-semibold tabular-nums">{{ $wr['total'] }}</td></tr>
                                        @empty<tr><td colspan="{{ count($sizes) + 2 }}" class="py-3 text-center text-slate-400">No warehouse stock.</td></tr>@endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        {{-- History --}}
                        <div x-show="tab==='history'" x-cloak class="space-y-2">
                            @forelse ($movements as $m)
                                <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                    <div><div class="text-slate-700">{{ $m->type->label() }} · {{ $m->variant?->label() }}</div><div class="text-[11px] text-slate-400">{{ $m->warehouse?->name }} · {{ $m->created_at->format('d M, h:i A') }}</div></div>
                                    <span class="tabular-nums font-medium {{ $m->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</span>
                                </div>
                            @empty<p class="text-sm text-slate-400">No movements yet.</p>@endforelse
                        </div>
                    </div>

                    @can('inventory.manage')
                        <div class="grid grid-cols-2 gap-2 border-t border-slate-100 p-3">
                            <button wire:click="openAdjust({{ $selected->id }})" class="rounded-lg border border-slate-200 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Adjust Stock</button>
                            <button wire:click="openTransfer({{ $selected->id }})" class="rounded-lg border border-slate-200 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Transfer</button>
                            @can('products.manage')<a href="{{ route('products.edit', $selected) }}" wire:navigate class="col-span-2 rounded-lg bg-blue-600 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">Edit Product</a>@endcan
                        </div>
                    @endcan
                </div>
            </aside>
        @endif
    </div>

    {{-- Adjust modal --}}
    @if ($showAdjust)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Adjust Stock</h3>
                <form wire:submit="saveAdjust" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Product</label>
                        <select wire:model.live="adjProductId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            <option value="">Select…</option>
                            @foreach (\App\Models\Product::orderBy('name')->pluck('name', 'id') as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Warehouse</label>
                        <select wire:model.live="adjWarehouse" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
                        </select>
                    </div>
                    @if ($adjProductId)
                        <div class="space-y-2">
                            <div class="text-xs font-medium text-slate-500">Set new quantity per variant</div>
                            @foreach (\App\Models\Product::find($adjProductId)?->variants ?? [] as $v)
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm text-slate-600">{{ $v->label() }}</span>
                                    <input type="number" min="0" wire:model="adjQty.{{ $v->id }}" class="w-24 rounded-md border-slate-300 text-sm shadow-sm">
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @error('quantity') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showAdjust', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Transfer modal --}}
    @if ($showTransfer)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Stock Transfer</h3>
                <form wire:submit="saveTransfer" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Product</label>
                        <select wire:model.live="trProductId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            <option value="">Select…</option>
                            @foreach (\App\Models\Product::orderBy('name')->pluck('name', 'id') as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                        </select>
                    </div>
                    @if ($trProductId)
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Variant</label>
                            <select wire:model="trVariantId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                <option value="">Select…</option>
                                @foreach (\App\Models\Product::find($trProductId)?->variants ?? [] as $v)<option value="{{ $v->id }}">{{ $v->label() }}</option>@endforeach
                            </select>
                            @error('trVariantId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">From</label><select wire:model="trFrom" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
                        <div><label class="block text-sm font-medium text-slate-700">To</label><select wire:model="trTo" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>@error('trTo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Quantity</label><input type="number" min="1" wire:model="trQty" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('trQty')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror @error('quantity')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showTransfer', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Transfer</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Import modal --}}
    @if ($showImport)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Import Stock</h3>
                <p class="mt-1 text-sm text-slate-500">CSV columns: <code class="text-xs">sku, qty, warehouse</code> (warehouse optional → default). Adds to stock.</p>
                <form wire:submit="import" class="mt-4 space-y-4">
                    <input type="file" wire:model="importFile" accept=".csv,text/csv" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    @error('importFile') <p class="text-xs text-red-600">{{ $message }}</p> @enderror
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showImport', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
