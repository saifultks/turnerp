@php $tk = '৳'; @endphp
<div>
    @if (session('saved'))
        <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Products</h1>
            <p class="text-sm text-slate-500">Manage your all products, stock and pricing</p>
        </div>
        <div class="flex items-center gap-2">
            @can('products.manage')
                <button wire:click="$set('showImport', true)" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 8l5-5 5 5M12 3v12"/></svg>
                    Import
                </button>
            @endcan
            <button wire:click="export" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                Export
            </button>
            @can('products.manage')
                <a href="{{ route('products.create') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Add New Product
                </a>
            @endcan
        </div>
    </div>

    <x-products-nav active="index" />

    {{-- KPI cards --}}
    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
            <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-violet-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg></span><div><div class="text-sm text-slate-500">Total Products</div><div class="text-2xl font-bold text-slate-900">{{ number_format($kpis['total']) }}</div></div></div>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
            <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-green-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span><div><div class="text-sm text-slate-500">Active Products</div><div class="text-2xl font-bold text-slate-900">{{ number_format($kpis['active']) }}</div><div class="text-[11px] text-slate-400">{{ $kpis['total'] ? round($kpis['active'] / $kpis['total'] * 100, 1) : 0 }}% of total</div></div></div>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
            <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-amber-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5 19h14a2 2 0 001.7-3L13.7 4a2 2 0 00-3.4 0L3.3 16A2 2 0 005 19z"/></svg></span><div><div class="text-sm text-slate-500">Low Stock</div><div class="text-2xl font-bold text-slate-900">{{ $kpis['low'] }}</div><div class="text-[11px] text-slate-400">{{ $kpis['total'] ? round($kpis['low'] / $kpis['total'] * 100, 1) : 0 }}% of total</div></div></div>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
            <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-red-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></span><div><div class="text-sm text-slate-500">Out of Stock</div><div class="text-2xl font-bold text-slate-900">{{ $kpis['out'] }}</div><div class="text-[11px] text-slate-400">{{ $kpis['total'] ? round($kpis['out'] / $kpis['total'] * 100, 1) : 0 }}% of total</div></div></div>
        </div>
        <div class="rounded-2xl bg-white p-4 ring-1 ring-slate-200">
            <div class="flex items-center gap-3"><span class="flex h-11 w-11 items-center justify-center rounded-full bg-blue-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5a2 2 0 011.4.6l7 7a2 2 0 010 2.8l-5 5a2 2 0 01-2.8 0l-7-7A2 2 0 015 12V7a4 4 0 014-4z"/></svg></span><div><div class="text-sm text-slate-500">Total Categories</div><div class="text-2xl font-bold text-slate-900">{{ $kpis['categories'] }}</div></div></div>
        </div>
    </div>

    <div class="flex flex-col gap-5 xl:flex-row">
        <div class="min-w-0 flex-1">
            {{-- Toolbar --}}
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search by name, SKU…" class="min-w-48 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <select wire:model.live="category" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"><option value="">All Categories</option>@foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                <select wire:model.live="brand" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"><option value="">All Brands</option>@foreach ($brands as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select>
                <select wire:model.live="status" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"><option value="">All Status</option>@foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                <button wire:click="$toggle('showFilters')" class="inline-flex items-center gap-1.5 rounded-md bg-blue-50 px-3 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h18M6 12h12M10 20h4"/></svg>More Filters</button>
                <button wire:click="resetFilters" class="rounded-md bg-slate-100 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200">Reset</button>
            </div>

            {{-- Bulk bar --}}
            @if (count($selected))
                <div class="mb-3 flex items-center justify-between rounded-lg bg-blue-50 px-4 py-2 text-sm text-blue-800">
                    <span>{{ count($selected) }} selected</span>
                    @can('products.manage')<button wire:click="deleteSelected" wire:confirm="Delete selected products?" class="rounded-md bg-red-600 px-3 py-1 text-xs font-semibold text-white hover:bg-red-700">Delete</button>@endcan
                </div>
            @endif

            {{-- Table --}}
            <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-3"><input type="checkbox" wire:model.live="selectAll" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"></th>
                                <th class="px-3 py-3">Product</th>
                                <th class="px-3 py-3">Category</th>
                                <th class="px-3 py-3">Unit</th>
                                <th class="px-3 py-3 text-right">Price</th>
                                <th class="px-3 py-3 text-right">Stock</th>
                                <th class="px-3 py-3">Status</th>
                                <th class="px-3 py-3">Created</th>
                                <th class="px-3 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($products as $product)
                                @php $st = $product->stockState((int) ($product->stock_total ?? 0)); @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-3"><input type="checkbox" wire:model.live="selected" value="{{ $product->id }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"></td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-slate-100">
                                                @if ($product->image_path)<img src="{{ Storage::url($product->image_path) }}" class="h-full w-full object-cover">
                                                @else<svg class="h-5 w-5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>@endif
                                            </div>
                                            <div><div class="font-medium text-slate-800">{{ $product->name }}</div><div class="text-xs text-slate-400">{{ $product->sku ?? 'No SKU' }}</div></div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3"><div class="text-slate-700">{{ $product->category?->name ?? '—' }}</div><div class="text-xs text-slate-400">{{ $product->brand?->name }}</div></td>
                                    <td class="px-3 py-3"><div class="text-slate-700">{{ $product->unit }}</div><div class="text-xs text-slate-400 capitalize">{{ $product->type }}</div></td>
                                    <td class="px-3 py-3 text-right"><div class="font-medium text-slate-800">{{ $tk }}{{ number_format((float) $product->selling_price, 0) }}</div><div class="text-xs text-slate-400">{{ $tk }}{{ number_format((float) $product->cost_price, 0) }}</div></td>
                                    <td class="px-3 py-3 text-right"><span class="tabular-nums font-medium {{ $st === 'out' ? 'text-red-600' : ($st === 'low' ? 'text-amber-600' : 'text-green-600') }}">{{ (int) ($product->stock_total ?? 0) }}</span></td>
                                    <td class="px-3 py-3">
                                        @if ($st === 'out')<span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">Out of Stock</span>
                                        @elseif ($st === 'low')<span class="inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">Low Stock</span>
                                        @else<span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $product->status->color() }}">{{ $product->status->label() }}</span>@endif
                                    </td>
                                    <td class="px-3 py-3 text-slate-500">{{ $product->created_at->format('d M Y') }}</td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center justify-end gap-1 text-slate-400">
                                            <button wire:click="quickView({{ $product->id }})" title="Quick view" class="rounded p-1 hover:bg-slate-100 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg></button>
                                            @can('products.manage')<a href="{{ route('products.edit', $product) }}" wire:navigate title="Edit" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z"/></svg></a>@endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No products found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500"><span>Show</span><select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>10</option><option>25</option><option>50</option></select></div>
                    <div>{{ $products->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Right filter panel --}}
        @if ($showFilters)
            <aside class="w-full shrink-0 xl:w-72">
                <div class="rounded-xl bg-white p-5 ring-1 ring-slate-200">
                    <div class="flex items-center justify-between"><h3 class="text-base font-semibold text-slate-800">Filter</h3><button wire:click="resetFilters" class="text-xs font-medium text-blue-600">Clear All</button></div>
                    <div class="mt-4 space-y-4">
                        <div><label class="block text-xs font-medium text-slate-600">Category</label><select wire:model.live="category" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">All categories</option>@foreach ($categories as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                        <div><label class="block text-xs font-medium text-slate-600">Brand</label><select wire:model.live="brand" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">All brands</option>@foreach ($brands as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
                        <div><label class="block text-xs font-medium text-slate-600">Status</label><select wire:model.live="status" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Status</option>@foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                        <div><label class="block text-xs font-medium text-slate-600">Stock Status</label><select wire:model.live="stockStatus" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Stock</option><option value="in">In Stock</option><option value="low">Low Stock</option><option value="out">Out of Stock</option></select></div>
                        <div><label class="block text-xs font-medium text-slate-600">Price Range</label><div class="mt-1 flex items-center gap-2"><input type="number" wire:model.live.debounce.500ms="minPrice" placeholder="Min" class="w-full rounded-md border-slate-300 text-sm shadow-sm"><span class="text-slate-400">–</span><input type="number" wire:model.live.debounce.500ms="maxPrice" placeholder="Max" class="w-full rounded-md border-slate-300 text-sm shadow-sm"></div></div>
                        <div><label class="block text-xs font-medium text-slate-600">Product Type</label><select wire:model.live="type" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Types</option><option value="physical">Physical</option><option value="digital">Digital</option></select></div>
                        <div><label class="block text-xs font-medium text-slate-600">Created Date</label><div class="mt-1 flex items-center gap-2"><input type="date" wire:model.live="dateFrom" class="w-full rounded-md border-slate-300 text-sm shadow-sm"><input type="date" wire:model.live="dateTo" class="w-full rounded-md border-slate-300 text-sm shadow-sm"></div></div>
                    </div>
                    <div class="mt-5 border-t border-slate-100 pt-4">
                        <div class="text-xs font-semibold text-slate-500">Saved Filters</div>
                        <button wire:click="$set('stockStatus', 'low')" class="mt-2 flex w-full items-center gap-2 rounded-lg bg-slate-50 px-3 py-2 text-left text-sm text-slate-600 hover:bg-slate-100">
                            <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-amber-100 text-amber-600">⚠️</span>
                            <span><span class="block font-medium text-slate-700">Low Stock Items</span><span class="block text-[11px] text-slate-400">Quick filter</span></span>
                        </button>
                    </div>
                </div>
            </aside>
        @endif
    </div>

    {{-- Quick view modal --}}
    @if ($quickViewProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded-lg bg-slate-100">
                            @if ($quickViewProduct->image_path)<img src="{{ Storage::url($quickViewProduct->image_path) }}" class="h-full w-full object-cover">@else<svg class="h-6 w-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.4"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>@endif
                        </div>
                        <div><h3 class="text-base font-bold text-slate-900">{{ $quickViewProduct->name }}</h3><p class="text-xs text-slate-400">{{ $quickViewProduct->sku }} · {{ $quickViewProduct->category?->name }} · {{ $quickViewProduct->brand?->name }}</p></div>
                    </div>
                    <button wire:click="closeQuickView" class="rounded p-1 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                </div>
                <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-400">Selling</div><div class="font-bold text-slate-800">{{ $tk }}{{ number_format((float) $quickViewProduct->selling_price, 0) }}</div></div>
                    <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-400">Cost</div><div class="font-bold text-slate-800">{{ $tk }}{{ number_format((float) $quickViewProduct->cost_price, 0) }}</div></div>
                    <div class="rounded-lg bg-slate-50 p-3"><div class="text-xs text-slate-400">Total Stock</div><div class="font-bold text-slate-800">{{ $quickViewProduct->totalStock() }}</div></div>
                </div>
                <div class="mt-4">
                    <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Variants</div>
                    <div class="mt-2 max-h-56 space-y-1 overflow-y-auto">
                        @forelse ($quickViewProduct->variants as $v)
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 px-3 py-2 text-sm">
                                <span class="text-slate-700">{{ $v->label() }} <span class="text-xs text-slate-400">{{ $v->sku }}</span></span>
                                <span class="tabular-nums text-slate-600">{{ $v->totalStock() }} in stock</span>
                            </div>
                        @empty<p class="text-sm text-slate-400">No variants.</p>@endforelse
                    </div>
                </div>
                @can('products.manage')
                    <a href="{{ route('products.edit', $quickViewProduct) }}" wire:navigate class="mt-4 block rounded-lg bg-blue-600 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">Edit Product</a>
                @endcan
            </div>
        </div>
    @endif

    {{-- Import modal --}}
    @if ($showImport)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Import Products</h3>
                <p class="mt-1 text-sm text-slate-500">CSV columns: <code class="text-xs">name, sku, category, brand, unit, type, cost price, selling price</code></p>
                <form wire:submit="import" class="mt-4 space-y-4">
                    <input type="file" wire:model="importFile" accept=".csv,text/csv" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    <div wire:loading wire:target="importFile" class="text-xs text-slate-500">Uploading…</div>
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
