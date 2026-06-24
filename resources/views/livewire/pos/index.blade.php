@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 2); @endphp
<div class="flex h-screen flex-col bg-slate-100" x-data="{ fs: false }">
    {{-- Top bar --}}
    <header class="flex items-center gap-3 border-b border-slate-200 bg-white px-4 py-2.5">
        <div class="flex items-center gap-2">
            <span class="text-xs font-semibold text-slate-400">Location</span>
            <select wire:model.live="warehouseId" class="rounded-md border-slate-300 py-1 text-sm font-medium">
                @foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach
            </select>
            <span class="rounded-md bg-blue-600 px-2 py-1 text-xs font-medium text-white">{{ now()->format('m/d/Y H:i') }}</span>
        </div>
        <div class="ml-auto flex items-center gap-1.5">
            <a href="{{ route('dashboard') }}" wire:navigate title="Back to ERP" class="flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg></a>
            <button wire:click="$set('showHeld', true)" title="Suspended" class="relative flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10 9v6m4-6v6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>@if(count($holds))<span class="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-amber-500 px-1 text-[10px] font-bold text-white">{{ count($holds) }}</span>@endif</button>
            <button wire:click="$set('showExpense', true)" title="Calculator/Expense" class="flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m-6 4h6m-6 4h2M5 3h14a2 2 0 012 2v14a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2z"/></svg></button>
            <button @click="fs=!fs; fs ? document.documentElement.requestFullscreen() : document.exitFullscreen()" title="Fullscreen" class="flex h-9 w-9 items-center justify-center rounded-md border border-slate-200 text-slate-500 hover:bg-slate-50"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/></svg></button>
            <button wire:click="$set('showExpense', true)" class="inline-flex items-center gap-1.5 rounded-md border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 hover:bg-slate-50"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add Expense</button>
        </div>
    </header>

    @if (session('pos'))
        <div class="flex items-center justify-center gap-3 bg-green-50 px-4 py-2 text-sm text-green-700">
            <span>{{ session('pos') }}</span>
            @if ($lastOrderId)
                <a href="{{ route('orders.invoice', $lastOrderId) }}" target="_blank"
                   class="inline-flex items-center gap-1 rounded-md bg-green-600 px-3 py-1 text-xs font-semibold text-white hover:bg-green-700">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a1 1 0 001-1v-4a1 1 0 00-1-1H9a1 1 0 00-1 1v4a1 1 0 001 1zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    Print Receipt
                </a>
                <a href="{{ route('orders.invoice', $lastOrderId) }}?print=1" target="_blank"
                   class="inline-flex items-center gap-1 rounded-md border border-green-300 bg-white px-3 py-1 text-xs font-medium text-green-700 hover:bg-green-50">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download PDF
                </a>
            @endif
        </div>
    @endif

    {{-- Body --}}
    <div class="flex min-h-0 flex-1">
        {{-- Left: customer + search + cart --}}
        <div class="flex w-3/5 flex-col border-r border-slate-200 bg-white">
            <div class="flex items-center gap-2 border-b border-slate-100 p-3">
                {{-- Customer --}}
                <div class="relative flex flex-1 items-center gap-2">
                    <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                    @if ($customer_id)
                        <span class="flex-1 rounded-md bg-slate-50 px-3 py-2 text-sm font-medium text-slate-700">{{ $walkinName }} · {{ $walkinPhone }}</span>
                        <button wire:click="clearCustomer" class="rounded-md px-2 py-2 text-xs font-semibold text-blue-600">Change</button>
                    @else
                        <div class="relative flex-1">
                            <input type="text" wire:model.live.debounce.300ms="customerSearch" placeholder="Walk-In Customer — search by phone/name" class="block w-full rounded-md border-slate-300 text-sm">
                            @if ($this->customerResults->isNotEmpty())
                                <div class="absolute z-30 mt-1 w-full overflow-hidden rounded-lg border border-slate-200 bg-white shadow-lg">
                                    @foreach ($this->customerResults as $c)<button wire:click="selectCustomer({{ $c->id }})" class="flex w-full justify-between px-3 py-2 text-left text-sm hover:bg-slate-50"><span class="font-medium text-slate-700">{{ $c->name }}</span><span class="text-xs text-slate-400">{{ $c->phone }}</span></button>@endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                    <button wire:click="$set('showAddCustomer', true)" title="Add customer" class="flex h-9 w-9 items-center justify-center rounded-md bg-blue-600 text-white hover:bg-blue-700"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg></button>
                </div>
            </div>

            {{-- Cart --}}
            <div class="min-h-0 flex-1 overflow-y-auto">
                @forelse ($cart as $i => $line)
                    <div wire:key="cart-{{ $i }}" class="flex items-center gap-3 border-b border-slate-100 px-4 py-2.5">
                        <div class="flex-1"><div class="text-sm font-medium text-slate-700">{{ $line['product_name'] }}</div><div class="text-xs text-slate-400">{{ $line['label'] ?? '' }} · {{ $money($line['unit_price']) }}</div></div>
                        <div class="flex items-center gap-1.5">
                            <button wire:click="decQty({{ $i }})" class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50">−</button>
                            <span class="w-9 text-center text-sm font-semibold tabular-nums">{{ $line['quantity'] }}</span>
                            <button wire:click="incQty({{ $i }})" class="flex h-7 w-7 items-center justify-center rounded-md border border-slate-200 text-slate-600 hover:bg-slate-50">+</button>
                        </div>
                        <div class="w-24 text-right text-sm font-semibold tabular-nums text-slate-800">{{ $money($line['quantity'] * $line['unit_price']) }}</div>
                        <button wire:click="removeLine({{ $i }})" class="text-slate-300 hover:text-red-500">&times;</button>
                    </div>
                @empty
                    <div class="flex h-full flex-col items-center justify-center text-center text-slate-400">
                        <div class="flex h-20 w-20 items-center justify-center rounded-full bg-slate-100"><svg class="h-9 w-9 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6A1 1 0 005.6 19H17m0 0a2 2 0 100 4 2 2 0 000-4zm-9 2a2 2 0 11-4 0 2 2 0 014 0z"/></svg></div>
                        <p class="mt-3 font-semibold text-slate-500">Your cart is empty</p>
                        <p class="text-sm">Tap a product tile or type to search.</p>
                    </div>
                @endforelse
            </div>

            {{-- Totals --}}
            <div class="border-t border-slate-200 bg-slate-50 px-4 py-3">
                <div class="flex items-center justify-between text-sm text-slate-600"><span>Items: {{ collect($cart)->sum('quantity') }}</span><span>Subtotal: <b class="tabular-nums">{{ $money($this->subtotal) }}</b></span></div>
                <div class="mt-2 flex items-center justify-between">
                    <div class="flex items-center gap-2 text-sm text-slate-600"><span>Discount</span><input type="number" step="0.01" wire:model.live="discount" class="w-24 rounded-md border-slate-300 py-1 text-right text-sm"></div>
                    <div class="text-lg font-bold text-slate-900">Total: <span class="tabular-nums">{{ $money($this->total) }}</span></div>
                </div>
                @error('cart')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Right: product browser --}}
        <div class="flex w-2/5 flex-col bg-slate-50">
            {{-- Search + tabs --}}
            <div class="border-b border-slate-200 bg-white p-3">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                    <input type="text" wire:model.live.debounce.300ms="search" placeholder="Enter Product name / SKU / Scan bar code" class="block w-full rounded-md border-slate-300 py-2 pl-10 text-sm">
                </div>
                <div class="mt-2 flex gap-1">
                    <button wire:click="$set('tab','featured')" wire:click.prefetch class="flex-1 rounded-md px-3 py-1.5 text-xs font-semibold {{ $tab==='featured' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">⭐ Featured</button>
                    <button wire:click="$set('tab','category')" class="flex-1 rounded-md px-3 py-1.5 text-xs font-semibold {{ $tab==='category' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">Category ({{ $this->categories->count() }})</button>
                    <button wire:click="$set('tab','brands')" class="flex-1 rounded-md px-3 py-1.5 text-xs font-semibold {{ $tab==='brands' ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">Brands ({{ $this->brands->count() }})</button>
                </div>
                @if ($tab === 'category')
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button wire:click="setCategory(null)" class="rounded-full px-2.5 py-1 text-xs {{ ! $categoryFilter ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">All</button>
                        @foreach ($this->categories as $cat)<button wire:click="setCategory({{ $cat->id }})" class="rounded-full px-2.5 py-1 text-xs {{ $categoryFilter==$cat->id ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">{{ $cat->name }} ({{ $cat->products_count }})</button>@endforeach
                    </div>
                @elseif ($tab === 'brands')
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        <button wire:click="setBrand(null)" class="rounded-full px-2.5 py-1 text-xs {{ ! $brandFilter ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">All</button>
                        @foreach ($this->brands as $br)<button wire:click="setBrand({{ $br->id }})" class="rounded-full px-2.5 py-1 text-xs {{ $brandFilter==$br->id ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-600' }}">{{ $br->name }} ({{ $br->products_count }})</button>@endforeach
                    </div>
                @endif
            </div>

            {{-- Grid --}}
            <div class="min-h-0 flex-1 overflow-y-auto p-3">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @forelse ($this->tiles as $p)
                        @php $stock = (int) ($p->stock_total ?? 0); $multi = (int) $p->variants_count > 1; @endphp
                        <button wire:click="pickProduct({{ $p->id }})" @disabled($stock <= 0) class="relative flex flex-col items-center rounded-lg border border-slate-200 bg-white p-2 text-center transition hover:border-blue-400 hover:shadow disabled:opacity-40">
                            @if ($multi)<span class="absolute right-1.5 top-1.5 rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-700">{{ $p->variants_count }} variations</span>@endif
                            <div class="flex h-14 w-14 items-center justify-center overflow-hidden rounded bg-slate-100">
                                @if ($p->image_path)<img src="{{ \Illuminate\Support\Facades\Storage::url($p->image_path) }}" class="h-full w-full object-cover">@else<svg class="h-6 w-6 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>@endif
                            </div>
                            <div class="mt-1.5 line-clamp-2 text-[11px] font-medium leading-tight text-slate-700">{{ $p->name }}</div>
                            <div class="text-[10px] text-slate-400">{{ $p->sku }}</div>
                            <div class="text-[10px] {{ $stock <= 0 ? 'text-red-500' : 'text-slate-400' }}">{{ number_format($stock) }} in stock</div>
                        </button>
                    @empty
                        <div class="col-span-full py-12 text-center text-sm text-slate-400">No products found.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom action bar --}}
    <footer class="flex items-center gap-2 border-t border-slate-200 bg-white px-3 py-2.5">
        <button wire:click="cancelSale" wire:confirm="Clear the cart?" class="inline-flex items-center gap-1.5 rounded-md border border-red-200 px-3 py-2 text-sm font-medium text-red-600 hover:bg-red-50"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>Cancel</button>
        <button wire:click="hold('draft')" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">📝 Draft</button>
        <button wire:click="hold('quotation')" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">📄 Quotation</button>
        <button wire:click="hold('suspend')" class="rounded-md px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">⏸ Suspend</button>
        <div class="ml-auto flex items-center gap-2">
            <button wire:click="checkout('credit')" class="rounded-md bg-rose-500 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-600">Credit Sale</button>
            <button wire:click="checkout('card')" class="rounded-md bg-violet-500 px-4 py-2 text-sm font-semibold text-white hover:bg-violet-600">💳 Card</button>
            <button wire:click="$set('showMultiPay', true)" class="rounded-md bg-slate-700 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Multiple Pay</button>
            <button wire:click="checkout('cash')" class="rounded-md bg-green-600 px-5 py-2 text-sm font-semibold text-white hover:bg-green-700">💵 Cash</button>
            <button wire:click="$set('showRecent', true)" class="rounded-full bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">🕒 Recent Transactions</button>
        </div>
    </footer>

    {{-- Variation picker modal --}}
    @if ($variantPickerProductId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-slate-800">Choose a variation</h3>
                    <button wire:click="$set('variantPickerProductId', null)" class="text-slate-400 hover:text-slate-600">&times;</button>
                </div>
                <div class="mt-4 max-h-96 space-y-2 overflow-y-auto">
                    @foreach ($this->pickerVariants as $v)
                        @php $vstock = (int) ($v->stock_total ?? 0); @endphp
                        <button wire:click="chooseVariant({{ $v->id }})" @disabled($vstock <= 0) class="flex w-full items-center justify-between rounded-lg border border-slate-200 px-3 py-2.5 text-left transition hover:border-blue-400 hover:bg-blue-50 disabled:opacity-40">
                            <div>
                                <div class="text-sm font-medium text-slate-700">{{ $v->label() }}</div>
                                <div class="text-xs text-slate-400">{{ $v->sku }} · <span class="{{ $vstock <= 0 ? 'text-red-500' : '' }}">{{ number_format($vstock) }} in stock</span></div>
                            </div>
                            <div class="text-sm font-semibold tabular-nums text-slate-800">{{ $money($v->effectivePrice()) }}</div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    {{-- Add customer modal --}}
    @if ($showAddCustomer)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Add Customer</h3>
                <form wire:submit="saveCustomer" class="mt-4 space-y-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Name *</label>
                        <input type="text" wire:model="newName" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        @error('newName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Phone *</label>
                        <input type="text" wire:model="newPhone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        @error('newPhone')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Email</label>
                        <input type="email" wire:model="newEmail" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-500">Address</label>
                        <textarea wire:model="newAddress" rows="2" placeholder="Street, area, city…"
                                  class="mt-1 block w-full rounded-lg border-slate-300 text-sm resize-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-3">
                        <button type="button" wire:click="$set('showAddCustomer', false)"
                                class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit"
                                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Multiple pay modal --}}
    @if ($showMultiPay)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Multiple Payment</h3>
                <p class="text-sm text-slate-500">Total due: <b>{{ $money($this->total) }}</b></p>
                <div class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Cash</label><input type="number" step="0.01" wire:model.live="payCash" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <div><label class="block text-xs font-medium text-slate-500">Card</label><input type="number" step="0.01" wire:model.live="payCard" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    @error('payCash')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <div class="flex justify-between text-sm text-slate-600"><span>Paid</span><span class="tabular-nums">{{ $money((float) $payCash + (float) $payCard) }}</span></div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-3"><button type="button" wire:click="$set('showMultiPay', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button wire:click="checkout('multiple')" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Complete</button></div>
                </div>
            </div>
        </div>
    @endif

    {{-- Add expense modal --}}
    @if ($showExpense)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Add Expense</h3>
                <form wire:submit="saveExpense" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Category *</label><input type="text" wire:model="expCategory" placeholder="e.g. Tea, Transport" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('expCategory')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-xs font-medium text-slate-500">Amount *</label><input type="number" step="0.01" wire:model="expAmount" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('expAmount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-xs font-medium text-slate-500">Paid via</label><select wire:model="expMethod" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="cash">Cash</option><option value="bkash">bKash</option><option value="bank_transfer">Bank</option><option value="card">Card</option></select></div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-3"><button type="button" wire:click="$set('showExpense', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Expense</button></div>
                </form>
            </div>
        </div>
    @endif

    {{-- Held orders modal --}}
    @if ($showHeld)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between"><h3 class="text-base font-semibold text-slate-800">Held / Suspended</h3><button wire:click="$set('showHeld', false)" class="text-slate-400">&times;</button></div>
                <div class="mt-4 space-y-2">
                    @forelse ($holds as $idx => $h)
                        <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                            <div><span class="font-medium capitalize text-slate-700">{{ $h['type'] }}</span> · <span class="text-slate-400">{{ $h['count'] }} items · {{ $h['time'] }}</span></div>
                            <div class="flex gap-2"><button wire:click="resumeHold({{ $idx }})" class="text-xs font-semibold text-green-600 hover:text-green-700">Resume</button><button wire:click="deleteHold({{ $idx }})" class="text-xs font-semibold text-red-500 hover:text-red-600">Delete</button></div>
                        </div>
                    @empty<p class="py-6 text-center text-sm text-slate-400">No held sales.</p>@endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Recent transactions modal --}}
    @if ($showRecent)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <div class="flex items-center justify-between"><h3 class="text-base font-semibold text-slate-800">Recent POS Transactions</h3><button wire:click="$set('showRecent', false)" class="text-slate-400">&times;</button></div>
                <div class="mt-4 max-h-96 overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="text-left text-[11px] uppercase text-slate-400"><tr><th class="py-2">Order</th><th class="py-2">Customer</th><th class="py-2 text-right">Total</th><th class="py-2">Time</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recent as $o)<tr><td class="py-2 font-medium text-slate-700">{{ $o->order_number }}</td><td class="py-2 text-slate-500">{{ $o->customer?->name ?? $o->shipping_name }}</td><td class="py-2 text-right tabular-nums">{{ $money($o->total) }}</td><td class="py-2 text-slate-400">{{ $o->created_at->format('M j, h:i A') }}</td></tr>
                            @empty<tr><td colspan="4" class="py-6 text-center text-slate-400">No sales yet.</td></tr>@endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
