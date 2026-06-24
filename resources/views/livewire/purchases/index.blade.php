<div class="p-4 sm:p-6">
    <x-purchases-nav active="index" />

    @if (session('saved'))
        <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    {{-- KPI Cards --}}
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Purchases</p>
            <p class="mt-1 text-2xl font-bold text-slate-800">{{ number_format($this->kpis['total']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Amount (৳)</p>
            <p class="mt-1 text-2xl font-bold text-slate-800">{{ number_format($this->kpis['total_amount'], 0) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Paid (৳)</p>
            <p class="mt-1 text-2xl font-bold text-green-600">{{ number_format($this->kpis['total_paid'], 0) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Due (৳)</p>
            <p class="mt-1 text-2xl font-bold text-red-600">{{ number_format($this->kpis['total_due'], 0) }}</p>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <input wire:model.live.debounce="search" type="search" placeholder="Search PO# or vendor…"
               class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-400 focus:ring-0 sm:w-56">
        <select wire:model.live="statusFilter" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
            <option value="">All Status</option>
            <option value="draft">Draft</option>
            <option value="ordered">Ordered</option>
            <option value="received">Received</option>
        </select>
        <select wire:model.live="vendorFilter" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
            <option value="">All Vendors</option>
            @foreach ($this->vendors as $v)
                <option value="{{ $v->id }}">{{ $v->name }}</option>
            @endforeach
        </select>
        <input wire:model.live="dateFrom" type="date" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
        <input wire:model.live="dateTo" type="date" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
        <div class="ml-auto">
            <button wire:click="openCreate" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                + New Purchase
            </button>
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">PO #</th>
                    <th class="px-4 py-3 text-left">Date</th>
                    <th class="px-4 py-3 text-left">Vendor</th>
                    <th class="px-4 py-3 text-left">Warehouse</th>
                    <th class="px-4 py-3 text-right">Items</th>
                    <th class="px-4 py-3 text-right">Total (৳)</th>
                    <th class="px-4 py-3 text-right">Paid (৳)</th>
                    <th class="px-4 py-3 text-right">Due (৳)</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($this->purchases as $purchase)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <button wire:click="openView({{ $purchase->id }})" class="font-mono text-blue-600 hover:underline">
                                {{ $purchase->purchase_number }}
                            </button>
                        </td>
                        <td class="px-4 py-3 text-slate-500">{{ $purchase->purchase_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $purchase->vendor->name }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $purchase->warehouse->name }}</td>
                        <td class="px-4 py-3 text-right text-slate-600">{{ $purchase->items_count }}</td>
                        <td class="px-4 py-3 text-right font-semibold">{{ number_format($purchase->total, 0) }}</td>
                        <td class="px-4 py-3 text-right text-green-600">{{ number_format($purchase->paid, 0) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $purchase->due > 0 ? 'text-red-600' : 'text-slate-400' }}">
                            {{ number_format($purchase->due, 0) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $purchase->statusBadge() }}">
                                {{ $purchase->statusLabel() }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1">
                                @if ($purchase->status !== 'received')
                                    <button wire:click="openPayment({{ $purchase->id }})" class="rounded p-1 text-slate-400 hover:text-green-600" title="Record Payment">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </button>
                                @endif
                                <button wire:click="openView({{ $purchase->id }})" class="rounded p-1 text-slate-400 hover:text-blue-600" title="View">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                </button>
                                @if ($purchase->status !== 'received')
                                    <button wire:click="deletePurchase({{ $purchase->id }})" wire:confirm="Delete this purchase?" class="rounded p-1 text-slate-400 hover:text-red-600" title="Delete">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="py-12 text-center text-sm text-slate-400">No purchases yet. Create your first purchase order.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $this->purchases->links() }}</div>
    </div>

    {{-- ══════════════════════════════════════════════════════════════════════
         Create / Edit Drawer
    ══════════════════════════════════════════════════════════════════════ --}}
    @if ($showCreate)
        <div class="fixed inset-0 z-40 flex">
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showCreate', false)"></div>
            <div class="relative ml-auto flex h-full w-full max-w-3xl flex-col bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-800">{{ $editId ? 'Edit Purchase' : 'New Purchase Order' }}</h2>
                    <button wire:click="$set('showCreate', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <div class="flex-1 overflow-y-auto p-5 space-y-5">
                    {{-- Header fields --}}
                    <div class="grid grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Vendor <span class="text-red-500">*</span></label>
                            <select wire:model="formVendorId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                                <option value="">Select vendor…</option>
                                @foreach ($this->vendors as $v)
                                    <option value="{{ $v->id }}">{{ $v->name }}</option>
                                @endforeach
                            </select>
                            @error('formVendorId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Warehouse <span class="text-red-500">*</span></label>
                            <select wire:model="formWarehouseId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                                <option value="">Select warehouse…</option>
                                @foreach ($this->warehouses as $w)
                                    <option value="{{ $w->id }}">{{ $w->name }}</option>
                                @endforeach
                            </select>
                            @error('formWarehouseId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Date <span class="text-red-500">*</span></label>
                            <input wire:model="formDate" type="date" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                            @error('formDate')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    {{-- Items --}}
                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <h3 class="text-sm font-semibold text-slate-700">Items</h3>
                            <button wire:click="addItem" type="button" class="text-sm font-medium text-blue-600 hover:text-blue-700">+ Add Row</button>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="min-w-full text-sm">
                                <thead class="bg-slate-50 text-xs text-slate-500">
                                    <tr>
                                        <th class="px-3 py-2 text-left w-64">Product</th>
                                        <th class="px-3 py-2 text-left w-32">Variant</th>
                                        <th class="px-3 py-2 text-right w-20">Qty</th>
                                        <th class="px-3 py-2 text-right w-28">Unit Cost (৳)</th>
                                        <th class="px-3 py-2 text-right w-24">Total (৳)</th>
                                        <th class="px-2 py-2 w-8"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($formItems as $i => $item)
                                        <tr>
                                            <td class="px-3 py-2">
                                                <select wire:model.live="formItems.{{ $i }}.product_id"
                                                        class="block w-full rounded border-slate-200 text-sm">
                                                    <option value="">Select product…</option>
                                                    @foreach ($this->products as $p)
                                                        <option value="{{ $p->id }}">{{ $p->name }}</option>
                                                    @endforeach
                                                </select>
                                                @error("formItems.{$i}.product_id")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                            </td>
                                            <td class="px-3 py-2">
                                                @if (!empty($item['variants']))
                                                    <select wire:model.live="formItems.{{ $i }}.variant_id"
                                                            class="block w-full rounded border-slate-200 text-sm">
                                                        <option value="">— variant —</option>
                                                        @foreach ($item['variants'] as $variant)
                                                            <option value="{{ $variant['id'] }}">{{ $variant['label'] }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <span class="text-xs text-slate-400">—</span>
                                                @endif
                                            </td>
                                            <td class="px-3 py-2">
                                                <input wire:model.live="formItems.{{ $i }}.qty" type="number" min="0.01" step="0.01"
                                                       class="block w-full rounded border-slate-200 text-right text-sm">
                                                @error("formItems.{$i}.qty")<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                            </td>
                                            <td class="px-3 py-2">
                                                <input wire:model.live="formItems.{{ $i }}.unit_cost" type="number" min="0" step="0.01"
                                                       class="block w-full rounded border-slate-200 text-right text-sm">
                                            </td>
                                            <td class="px-3 py-2 text-right font-medium text-slate-700">
                                                {{ number_format($item['total'] ?? 0, 2) }}
                                            </td>
                                            <td class="px-2 py-2 text-center">
                                                @if (count($formItems) > 1)
                                                    <button wire:click="removeItem({{ $i }})" type="button"
                                                            class="text-slate-300 hover:text-red-500">✕</button>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @error('formItems')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Totals --}}
                    <div class="ml-auto w-full max-w-xs space-y-2 rounded-lg bg-slate-50 p-4 text-sm">
                        <div class="flex justify-between text-slate-600">
                            <span>Subtotal</span>
                            <span class="font-medium">৳{{ number_format($formSubtotal, 2) }}</span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-600">Discount (৳)</span>
                            <input wire:model.live="formDiscount" type="number" min="0" step="0.01"
                                   class="w-28 rounded border-slate-200 text-right text-sm">
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-600">Tax (৳)</span>
                            <input wire:model.live="formTax" type="number" min="0" step="0.01"
                                   class="w-28 rounded border-slate-200 text-right text-sm">
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-600">Shipping (৳)</span>
                            <input wire:model.live="formShipping" type="number" min="0" step="0.01"
                                   class="w-28 rounded border-slate-200 text-right text-sm">
                        </div>
                        <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-slate-800">
                            <span>Total</span>
                            <span>৳{{ number_format($formTotal, 2) }}</span>
                        </div>
                    </div>

                    {{-- Notes --}}
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Notes</label>
                        <textarea wire:model="formNotes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                    </div>
                </div>

                {{-- Footer actions --}}
                <div class="border-t border-slate-200 px-5 py-4">
                    <div class="flex gap-3">
                        <button wire:click="$set('showCreate', false)" class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                            Cancel
                        </button>
                        <button wire:click="savePurchase('draft')" wire:loading.attr="disabled"
                                class="rounded-lg border border-blue-300 bg-blue-50 px-4 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100 disabled:opacity-50">
                            Save as Draft
                        </button>
                        <button wire:click="savePurchase('ordered')" wire:loading.attr="disabled"
                                class="ml-auto rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="savePurchase">Mark as Ordered</span>
                            <span wire:loading wire:target="savePurchase">Saving…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         View Drawer
    ══════════════════════════════════════════════════════════════════════ --}}
    @if ($showView && $viewPurchase)
        <div class="fixed inset-0 z-40 flex">
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showView', false)"></div>
            <div class="relative ml-auto flex h-full w-full max-w-2xl flex-col bg-white shadow-xl">
                {{-- Header --}}
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <div>
                        <h2 class="font-mono text-base font-semibold text-slate-800">{{ $viewPurchase->purchase_number }}</h2>
                        <p class="text-xs text-slate-500">{{ $viewPurchase->purchase_date->format('d M Y') }} · {{ $viewPurchase->warehouse->name }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $viewPurchase->statusBadge() }}">
                            {{ $viewPurchase->statusLabel() }}
                        </span>
                        <button wire:click="$set('showView', false)" class="ml-2 text-slate-400 hover:text-slate-600">✕</button>
                    </div>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto p-5">
                    {{-- Vendor info --}}
                    <div class="rounded-lg bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500 uppercase">Vendor</p>
                        <p class="mt-1 font-semibold text-slate-800">{{ $viewPurchase->vendor->name }}</p>
                        @if($viewPurchase->vendor->phone)<p class="text-sm text-slate-500">{{ $viewPurchase->vendor->phone }}</p>@endif
                        @if($viewPurchase->vendor->email)<p class="text-xs text-slate-400">{{ $viewPurchase->vendor->email }}</p>@endif
                    </div>

                    {{-- Items --}}
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-slate-700">Items</h3>
                        <table class="min-w-full text-sm">
                            <thead class="bg-slate-50 text-xs text-slate-500">
                                <tr>
                                    <th class="px-3 py-2 text-left">Product</th>
                                    <th class="px-3 py-2 text-right">Ordered</th>
                                    <th class="px-3 py-2 text-right">Received</th>
                                    <th class="px-3 py-2 text-right">Unit Cost</th>
                                    <th class="px-3 py-2 text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($viewPurchase->items as $item)
                                    <tr>
                                        <td class="px-3 py-2">
                                            <div class="font-medium">{{ $item->product->name }}</div>
                                            @if($item->variant)<div class="text-xs text-slate-400">{{ $item->variant->label() }}</div>@endif
                                        </td>
                                        <td class="px-3 py-2 text-right">{{ number_format($item->qty_ordered, 0) }}</td>
                                        <td class="px-3 py-2 text-right {{ $item->qty_received > 0 ? 'text-green-600' : 'text-slate-400' }}">
                                            {{ number_format($item->qty_received, 0) }}
                                        </td>
                                        <td class="px-3 py-2 text-right">৳{{ number_format($item->unit_cost, 2) }}</td>
                                        <td class="px-3 py-2 text-right font-medium">৳{{ number_format($item->total, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    {{-- Totals --}}
                    <div class="rounded-lg bg-slate-50 p-4 text-sm space-y-1.5">
                        <div class="flex justify-between text-slate-600"><span>Subtotal</span><span>৳{{ number_format($viewPurchase->subtotal, 2) }}</span></div>
                        @if($viewPurchase->discount > 0)
                            <div class="flex justify-between text-slate-600"><span>Discount</span><span>-৳{{ number_format($viewPurchase->discount, 2) }}</span></div>
                        @endif
                        @if($viewPurchase->tax > 0)
                            <div class="flex justify-between text-slate-600"><span>Tax</span><span>৳{{ number_format($viewPurchase->tax, 2) }}</span></div>
                        @endif
                        @if($viewPurchase->shipping_cost > 0)
                            <div class="flex justify-between text-slate-600"><span>Shipping</span><span>৳{{ number_format($viewPurchase->shipping_cost, 2) }}</span></div>
                        @endif
                        <div class="flex justify-between border-t border-slate-200 pt-2 font-bold text-slate-800">
                            <span>Total</span><span>৳{{ number_format($viewPurchase->total, 2) }}</span>
                        </div>
                        <div class="flex justify-between text-green-600 font-medium">
                            <span>Paid</span><span>৳{{ number_format($viewPurchase->paid, 2) }}</span>
                        </div>
                        <div class="flex justify-between {{ $viewPurchase->due > 0 ? 'text-red-600 font-semibold' : 'text-slate-400' }}">
                            <span>Due</span><span>৳{{ number_format($viewPurchase->due, 2) }}</span>
                        </div>
                    </div>

                    {{-- Notes --}}
                    @if($viewPurchase->notes)
                        <div class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">{{ $viewPurchase->notes }}</div>
                    @endif

                    {{-- Payment History --}}
                    @if($viewPurchase->payments->count())
                        <div>
                            <h3 class="mb-2 text-sm font-semibold text-slate-700">Payment History</h3>
                            <div class="space-y-2">
                                @foreach ($viewPurchase->payments as $pmt)
                                    <div class="flex items-center justify-between rounded-lg border border-slate-100 bg-white px-4 py-2.5 text-sm">
                                        <div>
                                            <span class="font-medium text-slate-800">৳{{ number_format($pmt->amount, 2) }}</span>
                                            <span class="ml-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $pmt->methodBadge() }}">{{ $pmt->methodLabel() }}</span>
                                            @if($pmt->reference)<span class="ml-1 text-xs text-slate-400">{{ $pmt->reference }}</span>@endif
                                        </div>
                                        <div class="flex items-center gap-3">
                                            <span class="text-xs text-slate-400">{{ $pmt->paid_at->format('d M Y') }}</span>
                                            @if($pmt->proof)
                                                <a href="{{ Storage::url($pmt->proof) }}" target="_blank" class="text-xs text-blue-600 hover:underline">Proof</a>
                                            @endif
                                            <button wire:click="deletePayment({{ $pmt->id }})" wire:confirm="Delete this payment?" class="text-slate-300 hover:text-red-500">✕</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Footer actions --}}
                <div class="border-t border-slate-200 px-5 py-4">
                    <div class="flex flex-wrap gap-2">
                        @if (in_array($viewPurchase->status, ['draft', 'ordered']))
                            <button wire:click="openEdit({{ $viewPurchase->id }})"
                                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">
                                Edit
                            </button>
                        @endif
                        @if ($viewPurchase->status !== 'received')
                            <button wire:click="receiveStock({{ $viewPurchase->id }})" wire:loading.attr="disabled"
                                    wire:confirm="Receive stock and update inventory?"
                                    class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50">
                                <span wire:loading.remove wire:target="receiveStock">Receive Stock</span>
                                <span wire:loading wire:target="receiveStock">Processing…</span>
                            </button>
                        @endif
                        @if ($viewPurchase->due > 0)
                            <button wire:click="openPayment({{ $viewPurchase->id }})"
                                    class="ml-auto rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                                Record Payment
                            </button>
                        @endif
                        @if ($viewPurchase->status === 'draft')
                            <button wire:click="deletePurchase({{ $viewPurchase->id }})" wire:confirm="Delete this purchase?"
                                    class="rounded-lg border border-red-200 px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                Delete
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ══════════════════════════════════════════════════════════════════════
         Payment Modal
    ══════════════════════════════════════════════════════════════════════ --}}
    @if ($showPayment)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-4">
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showPayment', false)"></div>
            <div class="relative w-full max-w-md rounded-xl bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-800">Record Payment</h2>
                    <button wire:click="$set('showPayment', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <div class="space-y-4 p-5">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Amount (৳) <span class="text-red-500">*</span></label>
                            <input wire:model="paymentAmount" type="number" min="0.01" step="0.01"
                                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-blue-400 focus:ring-0">
                            @error('paymentAmount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Date <span class="text-red-500">*</span></label>
                            <input wire:model="paymentDate" type="date"
                                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-blue-400 focus:ring-0">
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Payment Method <span class="text-red-500">*</span></label>
                        <select wire:model="paymentMethod" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="mobile_banking">Mobile Banking</option>
                            <option value="cheque">Cheque</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Reference / Transaction ID</label>
                        <input wire:model="paymentRef" type="text" placeholder="Optional reference number"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Proof of Payment</label>
                        <input wire:model="paymentProof" type="file" accept="image/*,.pdf"
                               class="mt-1 block w-full text-sm text-slate-500 file:mr-3 file:rounded file:border-0 file:bg-blue-50 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-blue-700 hover:file:bg-blue-100">
                        @error('paymentProof')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-slate-400">JPG, PNG or PDF · max 4 MB</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Notes</label>
                        <textarea wire:model="paymentNotes" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                    </div>
                </div>
                <div class="flex gap-3 border-t border-slate-200 px-5 py-4">
                    <button wire:click="$set('showPayment', false)" class="flex-1 rounded-lg border border-slate-200 py-2 text-sm text-slate-600 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button wire:click="savePayment" wire:loading.attr="disabled"
                            class="flex-1 rounded-lg bg-green-600 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50">
                        <span wire:loading.remove wire:target="savePayment">Save Payment</span>
                        <span wire:loading wire:target="savePayment">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
