<div class="mx-auto max-w-4xl">
    @php $tk = (auth()->user()->company?->currency ?? 'BDT') === 'BDT' ? '৳' : (auth()->user()->company?->currency ?? '').' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
    @if ($b2bMode)
        <div class="mb-4"><h1 class="text-xl font-bold text-slate-900">{{ $editing ? 'Edit B2B Order' : 'New B2B Order' }}</h1><p class="text-sm text-slate-500">Wholesale order for a B2B client</p></div>
        <x-b2b-nav active="sales" />
    @endif
    <form wire:submit="save" class="space-y-6">
        {{-- Customer / shipping --}}
        <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Customer &amp; Shipping</h2>

            @if ($b2bMode)
                <div class="mt-4">
                    <label class="block text-sm font-medium text-slate-700">B2B Client *</label>
                    <select wire:model.live="b2b_client_id" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        <option value="">— Select B2B client —</option>
                        @foreach ($b2bClients as $id => $clientName)<option value="{{ $id }}">{{ $clientName }}</option>@endforeach
                    </select>
                    @error('b2b_client_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            @else
                @if (! $customer_id && ! $newCustomer)
                    {{-- Customer search --}}
                    <div class="relative mt-4">
                        <input type="text" wire:model.live.debounce.300ms="customerSearch" placeholder="Search customer by phone, email or name…" class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        @if ($this->customerResults->isNotEmpty())
                            <div class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                                @foreach ($this->customerResults as $c)
                                    <button type="button" wire:click="selectCustomer({{ $c->id }})" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-slate-50">
                                        <span class="font-medium text-slate-700">{{ $c->name ?? 'Unnamed' }}</span>
                                        <span class="text-xs text-slate-400">{{ $c->phone }}{{ $c->email ? ' · '.$c->email : '' }}</span>
                                    </button>
                                @endforeach
                                <button type="button" wire:click="startNewCustomer" class="w-full border-t border-slate-100 bg-blue-50 px-3 py-2 text-left text-sm font-semibold text-blue-600 hover:bg-blue-100">+ Add new customer “{{ $customerSearch }}”</button>
                            </div>
                        @elseif (strlen(trim($customerSearch)) >= 2)
                            <div class="absolute z-20 mt-1 w-full rounded-lg border border-slate-200 bg-white p-2 shadow-lg">
                                <button type="button" wire:click="startNewCustomer" class="w-full rounded-md bg-blue-50 px-3 py-2 text-left text-sm font-semibold text-blue-600 hover:bg-blue-100">+ Add new customer “{{ $customerSearch }}”</button>
                            </div>
                        @endif
                    </div>
                    <button type="button" wire:click="startNewCustomer" class="mt-2 text-xs font-medium text-blue-600 hover:text-blue-700">or add a new customer manually →</button>
                @else
                    <div class="mt-3 flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                        <span class="text-slate-600">{{ $customer_id ? 'Existing customer' : 'New customer' }} · <b class="text-slate-800">{{ $shipping_name ?: '—' }}</b></span>
                        <button type="button" wire:click="clearCustomer" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Change</button>
                    </div>
                @endif
            @endif

            {{-- Shipping fields (shown once a customer/client is chosen) --}}
            @if ($b2bMode || $customer_id || $newCustomer)
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div><label class="block text-sm font-medium text-slate-700">Name *</label><input type="text" wire:model="shipping_name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('shipping_name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Phone *</label><input type="text" wire:model="shipping_phone" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('shipping_phone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="sm:col-span-2"><label class="block text-sm font-medium text-slate-700">Address</label><input type="text" wire:model="shipping_address" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">City</label><input type="text" wire:model="shipping_city" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    @unless ($b2bMode)
                        <div><label class="block text-sm font-medium text-slate-700">Source</label><select wire:model="source" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@foreach ($sources as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select></div>
                    @endunless
                </div>
            @endif
        </div>

        {{-- Items --}}
        <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Items</h2>
            @error('items') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror

            {{-- Product search --}}
            <div class="relative mt-3">
                <svg class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                <input type="text" wire:model.live.debounce.300ms="productSearch" placeholder="Search product by name or SKU…" class="block w-full rounded-md border-slate-300 py-2 pl-10 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                @if ($this->productResults->isNotEmpty())
                    <div class="absolute z-20 mt-1 w-full overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                        @foreach ($this->productResults as $p)
                            <button type="button" wire:click="pickProduct({{ $p->id }})" class="flex w-full items-center justify-between px-3 py-2 text-left text-sm hover:bg-slate-50">
                                <span><span class="font-medium text-slate-700">{{ $p->name }}</span> <span class="text-xs text-slate-400">{{ $p->sku }}</span></span>
                                <span class="text-xs text-slate-400">{{ $p->variants->count() > 1 ? $p->variants->count().' variants' : $money($p->selling_price ?? 0) }}</span>
                            </button>
                        @endforeach
                    </div>
                @elseif (strlen(trim($productSearch)) >= 2)
                    <div class="absolute z-20 mt-1 w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-400 shadow-lg">No product found. <button type="button" wire:click="addItem" class="font-semibold text-blue-600">Add custom item</button></div>
                @endif
            </div>
            <button type="button" wire:click="addItem" class="mt-2 text-xs font-medium text-blue-600 hover:text-blue-700">+ Add a custom (non-catalogue) item</button>

            {{-- Selected items --}}
            <div class="mt-4 space-y-2">
                <div class="hidden grid-cols-12 gap-2 px-2 text-[11px] font-medium uppercase tracking-wide text-slate-400 sm:grid"><span class="col-span-5">Product</span><span class="col-span-2 text-center">Qty</span><span class="col-span-2 text-right">Unit Price</span><span class="col-span-2 text-right">Total</span><span class="col-span-1"></span></div>
                @forelse ($items as $i => $item)
                    <div wire:key="item-{{ $i }}" class="grid grid-cols-12 items-center gap-2 rounded-lg border border-slate-200 p-2">
                        <div class="col-span-12 sm:col-span-5">
                            @if (! empty($item['variant_id']))
                                <div class="text-sm font-medium text-slate-700">{{ $item['product_name'] ?? '' }}</div>
                                <div class="text-xs text-slate-400">{{ collect([$item['color'] ?? null, $item['size'] ?? null])->filter()->implode(' / ') ?: ($item['sku'] ?? '') }}</div>
                            @else
                                <input type="text" wire:model="items.{{ $i }}.product_name" placeholder="Item name *" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                @error("items.$i.product_name")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                        </div>
                        <div class="col-span-4 sm:col-span-2">
                            <input type="number" min="0.001" step="any" inputmode="decimal" wire:model.live="items.{{ $i }}.quantity" class="block w-full rounded-md border-slate-300 text-center text-sm shadow-sm">
                            @error("items.$i.quantity")<p class="mt-1 text-center text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-span-4 sm:col-span-2"><input type="number" step="0.01" wire:model.live="items.{{ $i }}.unit_price" class="block w-full rounded-md border-slate-300 text-right text-sm shadow-sm"></div>
                        <div class="col-span-3 sm:col-span-2 text-right text-sm font-semibold tabular-nums text-slate-700">{{ $money((float) ($item['quantity'] ?? 0) * (float) ($item['unit_price'] ?? 0)) }}</div>
                        <div class="col-span-1 flex items-center justify-end"><button type="button" wire:click="removeItem({{ $i }})" class="text-slate-400 hover:text-red-600" title="Remove">&times;</button></div>
                    </div>
                @empty
                    <div class="rounded-lg border border-dashed border-slate-200 py-8 text-center text-sm text-slate-400">No items yet — search and add products above.</div>
                @endforelse
            </div>
        </div>

        {{-- Variant picker modal --}}
        @if ($variantPickerProduct)
            <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
                <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                    <h3 class="text-base font-semibold text-slate-800">Choose a variation — {{ $variantPickerProduct->name }}</h3>
                    <div class="mt-4 max-h-80 space-y-1.5 overflow-y-auto">
                        @foreach ($variantPickerProduct->variants as $v)
                            <button type="button" wire:click="chooseVariant({{ $v->id }})" class="flex w-full items-center justify-between rounded-lg border border-slate-200 px-3 py-2.5 text-left text-sm hover:border-blue-300 hover:bg-blue-50">
                                <span class="font-medium text-slate-700">{{ $v->label() }}</span>
                                <span class="text-xs text-slate-500">{{ $money($v->effectivePrice()) }} · {{ $v->totalStock() }} in stock</span>
                            </button>
                        @endforeach
                    </div>
                    <div class="mt-4 flex justify-end border-t border-slate-100 pt-3"><button type="button" wire:click="$set('variantPickerProductId', null)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button></div>
                </div>
            </div>
        @endif

        {{-- Totals --}}
        <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Discount</label>
                    <input type="number" step="0.01" wire:model.live="discount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Shipping charge</label>
                    <input type="number" step="0.01" wire:model.live="shipping_charge" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Advance paid</label>
                    <input type="number" step="0.01" wire:model="advance_paid" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
            </div>
            <div class="mt-4 flex justify-end">
                <dl class="w-56 space-y-1 text-sm">
                    <div class="flex justify-between text-slate-600"><dt>Subtotal</dt><dd class="tabular-nums">{{ number_format($this->subtotal, 2) }}</dd></div>
                    <div class="flex justify-between text-slate-600"><dt>Discount</dt><dd class="tabular-nums">-{{ number_format((float) $discount, 2) }}</dd></div>
                    <div class="flex justify-between text-slate-600"><dt>Shipping</dt><dd class="tabular-nums">{{ number_format((float) $shipping_charge, 2) }}</dd></div>
                    <div class="flex justify-between border-t border-slate-200 pt-1 font-semibold text-slate-900"><dt>Total</dt><dd class="tabular-nums">{{ number_format($this->total, 2) }}</dd></div>
                </dl>
            </div>
        </div>

        <div class="flex justify-end gap-2">
            <a href="{{ route('orders.index') }}" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</a>
            <button type="submit" class="rounded-md bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                <span wire:loading.remove wire:target="save">{{ $editing ? 'Update order' : 'Create order' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
