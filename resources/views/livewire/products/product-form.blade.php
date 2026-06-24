<div class="mx-auto max-w-4xl">
    <form wire:submit="save" class="space-y-6">
        <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Product Details</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Product name *</label>
                    <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">SKU</label>
                    <input type="text" wire:model="sku" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @error('sku') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Status</label>
                    <select wire:model="status" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Unit</label>
                    <input type="text" list="unitList" wire:model="unit" placeholder="Pcs" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <datalist id="unitList">@foreach ($unitList as $u)<option value="{{ $u }}">@endforeach</datalist>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Product type</label>
                    <select wire:model="type" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="physical">Physical</option>
                        <option value="digital">Digital</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Category</label>
                    <input type="text" list="categoryList" wire:model="category" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <datalist id="categoryList">@foreach ($categoryList as $c)<option value="{{ $c }}">@endforeach</datalist>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Brand</label>
                    <input type="text" list="brandList" wire:model="brand" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <datalist id="brandList">@foreach ($brandList as $b)<option value="{{ $b }}">@endforeach</datalist>
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-slate-700">Description</label>
                    <textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Pricing & Image</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Cost price</label>
                    <input type="number" step="0.01" wire:model="cost_price" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Selling price</label>
                    <input type="number" step="0.01" wire:model="selling_price" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Low stock alert at</label>
                    <input type="number" wire:model="low_stock_threshold" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
                <div class="sm:col-span-3">
                    <label class="block text-sm font-medium text-slate-700">Image</label>
                    @if ($existingImage)<img src="{{ Storage::url($existingImage) }}" class="mt-2 h-16 rounded">@endif
                    <input type="file" wire:model="image" accept="image/*" class="mt-2 block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    <div wire:loading wire:target="image" class="mt-1 text-xs text-slate-500">Uploading…</div>
                    @error('image') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-800">{{ $sizeMatrix ? 'Variants & Stock' : 'Stock' }}</h2>
                    <p class="text-xs text-slate-500">{{ $sizeMatrix ? 'Color / size combinations with opening stock quantity.' : 'Opening stock quantity for this product.' }}</p>
                </div>
                <div class="flex items-center gap-2">
                    @if ($warehouseList->isNotEmpty())
                        <select wire:model="warehouseId" class="rounded-md border-slate-300 text-sm shadow-sm">
                            @foreach ($warehouseList as $wh)<option value="{{ $wh->id }}">{{ $wh->name }}</option>@endforeach
                        </select>
                    @endif
                    @if ($sizeMatrix)
                        <button type="button" wire:click="addVariant" class="rounded-md bg-slate-100 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-200">+ Add variant</button>
                    @endif
                </div>
            </div>

            @if ($sizeMatrix)
                <div class="mt-4 space-y-2">
                    <div class="hidden grid-cols-12 gap-2 px-2 text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:grid">
                        <span class="col-span-2">Color</span><span class="col-span-2">Size</span><span class="col-span-2">SKU</span><span class="col-span-2">Barcode</span><span class="col-span-2">Price</span><span class="col-span-1">Stock Qty</span><span class="col-span-1"></span>
                    </div>
                    @foreach ($variants as $i => $v)
                        <div wire:key="variant-{{ $i }}" class="grid grid-cols-12 gap-2 rounded-lg border border-slate-200 p-2">
                            <input type="text" wire:model="variants.{{ $i }}.color" placeholder="Color" class="col-span-6 sm:col-span-2 rounded-md border-slate-300 text-sm shadow-sm">
                            <input type="text" wire:model="variants.{{ $i }}.size" placeholder="Size" class="col-span-6 sm:col-span-2 rounded-md border-slate-300 text-sm shadow-sm">
                            <input type="text" wire:model="variants.{{ $i }}.sku" placeholder="SKU" class="col-span-6 sm:col-span-2 rounded-md border-slate-300 text-sm shadow-sm">
                            <input type="text" wire:model="variants.{{ $i }}.barcode" placeholder="Barcode" class="col-span-6 sm:col-span-2 rounded-md border-slate-300 text-sm shadow-sm">
                            <input type="number" step="0.01" wire:model="variants.{{ $i }}.price" placeholder="Price" class="col-span-6 sm:col-span-2 rounded-md border-slate-300 text-sm shadow-sm">
                            <input type="number" min="0" wire:model="variants.{{ $i }}.qty" placeholder="Qty" class="col-span-5 sm:col-span-1 rounded-md border-slate-300 text-sm shadow-sm">
                            <button type="button" wire:click="removeVariant({{ $i }})" class="col-span-1 flex items-center justify-center text-slate-400 hover:text-red-600">&times;</button>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4 max-w-xs">
                    <label class="block text-xs font-medium text-slate-500">Stock Quantity</label>
                    <input type="number" min="0" wire:model="variants.0.qty" placeholder="0" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    <p class="mt-1 text-[11px] text-slate-400">Selling/cost price is set above. No size/colour breakdown in General mode.</p>
                </div>
            @endif
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('products.index') }}" wire:navigate class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
            <button type="submit" class="rounded-md bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                <span wire:loading.remove wire:target="save">{{ $editing ? 'Update product' : 'Create product' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
