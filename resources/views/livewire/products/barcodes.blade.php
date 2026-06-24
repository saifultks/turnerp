<div>
    <div class="mb-1 flex items-center justify-between">
        <div><h1 class="text-xl font-bold text-slate-900">Products</h1><p class="text-sm text-slate-500">Manage your all products, stock and pricing</p></div>
    </div>
    <x-products-nav active="barcodes" />

    <div class="mb-4 flex items-center justify-between gap-3">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search by product, SKU, barcode…" class="w-72 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <button onclick="window.print()" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Print</button>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
        @forelse ($variants as $v)
            <div class="rounded-xl bg-white p-4 text-center ring-1 ring-slate-200">
                <div class="truncate text-sm font-medium text-slate-800">{{ $v->product->name }}</div>
                <div class="text-xs text-slate-400">{{ $v->label() }}</div>
                {{-- Simple barcode visual from the code --}}
                <div class="mt-3 flex h-12 items-end justify-center gap-px">
                    @php $code = $v->barcode ?: $v->sku ?: ('SKU'.$v->id); @endphp
                    @foreach (str_split(substr(md5($code), 0, 24)) as $ch)
                        <span class="inline-block w-0.5 bg-slate-800" style="height: {{ 20 + (hexdec($ch) % 16) * 2 }}px"></span>
                    @endforeach
                </div>
                <div class="mt-1 font-mono text-xs tracking-widest text-slate-600">{{ $code }}</div>
            </div>
        @empty
            <div class="col-span-full rounded-xl bg-white py-12 text-center text-slate-400 ring-1 ring-slate-200">No barcode items. Add products with variants first.</div>
        @endforelse
    </div>
    <div class="mt-4">{{ $variants->links() }}</div>
</div>
