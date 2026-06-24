@php $tk = '৳'; @endphp
<div>
    @if (session('saved'))
        <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ $b2bScope ? 'B2B Sales' : 'Orders' }}</h1>
            <p class="text-sm text-slate-500">{{ $b2bScope ? 'Wholesale orders from B2B clients' : 'Manage and track all retail customer orders' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <button wire:click="export" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
                Export
            </button>
            @can($b2bScope ? 'b2b.manage' : 'orders.create')
                <a href="{{ $b2bScope ? route('b2b.orders.create') : route('orders.create') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg px-4 py-2 text-sm font-semibold text-white {{ $b2bScope ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-blue-600 hover:bg-blue-700' }}">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    {{ $b2bScope ? 'New B2B Order' : 'Create Order' }}
                </a>
            @endcan
        </div>
    </div>

    @if ($b2bScope)<x-b2b-nav active="sales" />@endif

    {{-- Status KPI cards --}}
    <div class="mb-5 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-5 xl:grid-cols-7">
        @foreach ($statusCards as $card)
            <button wire:click="setStatus('{{ $card['value'] }}')"
                    class="rounded-xl bg-white p-3 text-left ring-1 transition {{ $status === $card['value'] ? 'ring-blue-400 ring-2' : 'ring-slate-200 hover:ring-blue-300' }}">
                <div class="flex items-center justify-between">
                    <span class="inline-flex rounded-md px-1.5 py-0.5 text-[10px] font-medium {{ $card['color'] }}">{{ $card['label'] }}</span>
                </div>
                <div class="mt-2 flex items-baseline gap-1.5">
                    <span class="text-xl font-bold tabular-nums text-slate-800">{{ $card['count'] }}</span>
                    <span class="text-[11px] text-slate-400">{{ $card['pct'] }}%</span>
                </div>
            </button>
        @endforeach
        <div class="rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 p-3 text-white">
            <div class="text-[11px] font-medium text-blue-100">Total Orders</div>
            <div class="mt-2 text-2xl font-bold tabular-nums">{{ $totalOrders }}</div>
            <div class="text-[11px] text-blue-100">100%</div>
        </div>
    </div>

    {{-- Filter bar --}}
    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
        <input type="date" wire:model.live="dateFrom" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <span class="text-slate-400">–</span>
        <input type="date" wire:model.live="dateTo" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <select wire:model.live="status" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Status</option>
            @foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="paymentMethod" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Payment</option>
            @foreach ($paymentMethods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
        <select wire:model.live="courier" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Courier</option>
            @foreach ($couriers as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
        </select>
        <select wire:model.live="source" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All Sources</option>
            @foreach ($sources as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search order, customer, phone…"
               class="min-w-48 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <button wire:click="resetFilters" class="rounded-md bg-slate-100 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200">Reset</button>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Order ID</th>
                        <th class="px-4 py-3">Customer</th>
                        <th class="px-4 py-3">Source</th>
                        <th class="px-4 py-3">Date</th>
                        <th class="px-4 py-3 text-right">Amount</th>
                        <th class="px-4 py-3 text-right">Collected</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Payment</th>
                        <th class="px-4 py-3">Courier</th>
                        <th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($orders as $order)
                        <tr class="hover:bg-slate-50 {{ $selectedId === $order->id ? 'bg-blue-50/50' : '' }}">
                            <td class="px-4 py-3 font-semibold text-slate-800">{{ $order->order_number }}</td>
                            <td class="px-4 py-3">
                                <div class="text-slate-800">{{ $order->customer?->name ?? $order->b2bClient?->company_name ?? $order->shipping_name ?? '—' }}</div>
                                <div class="text-xs text-slate-400">{{ $order->customer?->phone ?? $order->shipping_phone }}</div>
                            </td>
                            <td class="px-4 py-3"><x-source-icon :source="$order->source" /></td>
                            <td class="px-4 py-3 text-slate-500">{{ $order->created_at->format('d M Y') }}<div class="text-xs text-slate-400">{{ $order->created_at->format('h:i A') }}</div></td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $tk }}{{ number_format((float) $order->total, 0) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $order->final_collected_amount !== null ? $tk.number_format((float) $order->final_collected_amount, 0) : '—' }}</td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                            <td class="px-4 py-3 text-slate-600">{{ $order->payment_method?->label() ?? (((float) $order->advance_paid) > 0 ? 'Advance' : '—') }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $order->courier_name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1.5 text-slate-400">
                                    <button wire:click="selectOrder({{ $order->id }})" title="View" class="rounded p-1 hover:bg-slate-100 hover:text-blue-600">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg>
                                    </button>
                                    @can($b2bScope ? 'b2b.manage' : 'orders.update')
                                        <a href="{{ $b2bScope ? route('b2b.orders.edit', $order) : route('orders.edit', $order) }}" wire:navigate title="Edit" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z"/></svg>
                                        </a>
                                    @endcan
                                    @if ($order->status === \App\Enums\OrderStatus::ReadyToShip)
                                        @can($b2bScope ? 'b2b.manage' : 'orders.change_status')
                                            <button wire:click="openCourierModal({{ $order->id }})" title="Send to Courier" class="rounded p-1 hover:bg-green-50 hover:text-green-600">
                                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0"/></svg>
                                            </button>
                                        @endcan
                                    @endif
                                    @can($b2bScope ? 'b2b.manage' : 'orders.change_status')
                                        <button wire:click="openStatusModal({{ $order->id }})" title="Change status" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700">
                                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h.01M12 12h.01M19 12h.01"/></svg>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="px-4 py-12 text-center text-slate-400">No orders found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
            <div class="flex items-center gap-2 text-sm text-slate-500">
                <span>Show</span>
                <select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option>10</option><option>25</option><option>50</option><option>100</option>
                </select>
                <span>per page</span>
            </div>
            <div>{{ $orders->links() }}</div>
        </div>
    </div>

    {{-- Detail drawer --}}
    @if ($selected)
        <div class="fixed inset-0 z-40" x-data="{ tab: 'overview' }">
            <div class="absolute inset-0 bg-slate-900/30" wire:click="closeDrawer"></div>
            <aside class="absolute right-0 top-0 flex h-full w-full max-w-md flex-col bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <h2 class="text-base font-bold text-slate-900">Order {{ $selected->order_number }}</h2>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $selected->status->color() }}">{{ $selected->status->label() }}</span>
                        </div>
                        <p class="text-xs text-slate-400">{{ $selected->created_at->format('d M Y, h:i A') }}</p>
                    </div>
                    <button wire:click="closeDrawer" class="rounded-md p-1.5 text-slate-400 hover:bg-slate-100">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Tabs --}}
                <div class="flex gap-1 border-b border-slate-100 px-3">
                    @foreach (['overview' => 'Overview', 'items' => 'Items ('.$selected->items->count().')', 'timeline' => 'Timeline'] as $key => $label)
                        <button @click="tab='{{ $key }}'" :class="tab==='{{ $key }}' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700'"
                                class="border-b-2 px-3 py-2.5 text-sm font-medium">{{ $label }}</button>
                    @endforeach
                </div>

                <div class="flex-1 overflow-y-auto p-5">
                    {{-- Overview --}}
                    <div x-show="tab==='overview'" class="space-y-5">
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Customer</h3>
                            <div class="mt-2 text-sm">
                                <div class="font-medium text-slate-800">{{ $selected->customer?->name ?? $selected->b2bClient?->company_name ?? $selected->shipping_name }}</div>
                                <div class="text-slate-500">{{ $selected->customer?->phone ?? $selected->shipping_phone }}</div>
                                @if ($selected->shipping_address)<div class="text-slate-500">{{ $selected->shipping_address }}, {{ $selected->shipping_city }}</div>@endif
                                <div class="mt-1"><x-source-icon :source="$selected->source" /></div>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Financials</h3>
                            <dl class="mt-2 space-y-1.5 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Subtotal</dt><dd class="tabular-nums text-slate-700">{{ $tk }}{{ number_format((float) $selected->subtotal, 0) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Discount</dt><dd class="tabular-nums text-slate-700">{{ $tk }}{{ number_format((float) $selected->discount, 0) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Shipping</dt><dd class="tabular-nums text-slate-700">{{ $tk }}{{ number_format((float) $selected->shipping_charge, 0) }}</dd></div>
                                <div class="flex justify-between border-t border-slate-100 pt-1.5 font-semibold"><dt class="text-slate-700">Total</dt><dd class="tabular-nums text-slate-900">{{ $tk }}{{ number_format((float) $selected->total, 0) }}</dd></div>
                                @if ($selected->final_collected_amount !== null)
                                    <div class="flex justify-between text-green-600"><dt>Collected</dt><dd class="tabular-nums font-semibold">{{ $tk }}{{ number_format((float) $selected->final_collected_amount, 0) }}</dd></div>
                                @endif
                            </dl>
                        </div>
                        @if ($selected->payment_method || $selected->courier_name || $selected->tracking_number)
                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Delivery</h3>
                                <dl class="mt-2 space-y-1.5 text-sm">
                                    @if ($selected->payment_method)<div class="flex justify-between"><dt class="text-slate-500">Payment</dt><dd class="text-slate-700">{{ $selected->payment_method->label() }}</dd></div>@endif
                                    @if ($selected->courier_name)<div class="flex justify-between"><dt class="text-slate-500">Courier</dt><dd class="text-slate-700">{{ $selected->courier_name }}</dd></div>@endif
                                    @if ($selected->tracking_number)<div class="flex justify-between"><dt class="text-slate-500">Tracking</dt><dd class="text-slate-700">{{ $selected->tracking_number }}</dd></div>@endif
                                    @if ($selected->delivery_date)<div class="flex justify-between"><dt class="text-slate-500">Delivered</dt><dd class="text-slate-700">{{ $selected->delivery_date->format('d M Y') }}</dd></div>@endif
                                </dl>
                            </div>
                        @endif
                        @if ($selected->notes || $selected->hold_note || $selected->cancel_reason)
                            <div>
                                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Notes</h3>
                                <p class="mt-2 text-sm text-slate-600">{{ $selected->notes ?? $selected->hold_note ?? $selected->cancel_reason }}</p>
                            </div>
                        @endif
                    </div>

                    {{-- Items --}}
                    <div x-show="tab==='items'" x-cloak class="space-y-2">
                        @foreach ($selected->items as $item)
                            <div class="flex items-center justify-between rounded-lg border border-slate-100 p-3 text-sm">
                                <div>
                                    <div class="font-medium text-slate-800">{{ $item->product_name }}</div>
                                    <div class="text-xs text-slate-400">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }} {{ $item->sku ? '· '.$item->sku : '' }}</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-slate-700">{{ $item->quantity }} × {{ $tk }}{{ number_format((float) $item->unit_price, 0) }}</div>
                                    <div class="text-xs font-semibold text-slate-800">{{ $tk }}{{ number_format((float) $item->line_total, 0) }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Timeline --}}
                    <div x-show="tab==='timeline'" x-cloak class="space-y-4">
                        @forelse ($selected->statusHistories as $h)
                            <div class="flex gap-3">
                                <div class="mt-1 flex h-2 w-2 shrink-0 rounded-full bg-blue-500"></div>
                                <div>
                                    <div class="text-sm font-medium text-slate-700">{{ $h->to_status?->label() }}</div>
                                    @if ($h->note)<div class="text-xs text-slate-500">{{ $h->note }}</div>@endif
                                    <div class="text-[11px] text-slate-400">{{ $h->user?->name ? $h->user->name.' · ' : '' }}{{ $h->created_at->format('d M Y, h:i A') }}</div>
                                </div>
                            </div>
                        @empty
                            <p class="text-sm text-slate-400">No history yet.</p>
                        @endforelse
                    </div>
                </div>

                <div class="border-t border-slate-100 p-4 space-y-2">
                    <div class="flex gap-2">
                        <a href="{{ route('orders.invoice', $selected) }}" target="_blank"
                           class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-slate-200 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a1 1 0 001-1v-4a1 1 0 00-1-1H9a1 1 0 00-1 1v4a1 1 0 001 1zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                            Print Invoice
                        </a>
                        <a href="{{ route('orders.invoice', $selected) }}?print=1" target="_blank"
                           class="flex flex-1 items-center justify-center gap-1.5 rounded-lg border border-blue-200 bg-blue-50 py-2 text-sm font-medium text-blue-700 hover:bg-blue-100">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            Download PDF
                        </a>
                    </div>
                    @can($b2bScope ? 'b2b.manage' : 'orders.update')
                        <a href="{{ $b2bScope ? route('b2b.orders.edit', $selected) : route('orders.edit', $selected) }}" wire:navigate class="block rounded-lg bg-blue-600 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">Edit Order</a>
                    @endcan
                </div>
            </aside>
        </div>
    @endif

    {{-- Status change modal --}}
    @if ($showStatusModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Change order status</h3>
                <form wire:submit="changeStatus" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">New status</label>
                        <select wire:model.live="targetStatus" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Select…</option>
                            @foreach ($statuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                        @error('targetStatus') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($targetStatus === \App\Enums\OrderStatus::Delivered->value)
                        <div class="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Final collected amount *</label>
                                <input type="number" step="0.01" wire:model="final_collected_amount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                @error('final_collected_amount') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Payment method *</label>
                                <select wire:model="payment_method" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                    <option value="">Select…</option>
                                    @foreach ($paymentMethods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                                </select>
                                @error('payment_method') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Delivery date *</label>
                                <input type="date" wire:model="delivery_date" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                @error('delivery_date') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Courier name *</label>
                                <input type="text" wire:model="courier_name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                @error('courier_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Delivery charge *</label>
                                <input type="number" step="0.01" wire:model="delivery_charge" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                @error('delivery_charge') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Tracking number</label>
                                <input type="text" wire:model="tracking_number" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-sm font-medium text-slate-700">
                            Note
                            @if (in_array($targetStatus, [\App\Enums\OrderStatus::Hold->value, \App\Enums\OrderStatus::Cancel->value])) <span class="text-red-600">*</span> @endif
                        </label>
                        <textarea wire:model="note" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                        @error('note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showStatusModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Update status</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Send to courier modal --}}
    @if ($showCourierModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Send to Courier</h3>
                <p class="mt-1 text-sm text-slate-500">Push this order to a courier portal via API.</p>

                @if ($sendCouriers->isEmpty())
                    <div class="mt-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">
                        No courier API is connected yet. Connect one in
                        <a href="{{ route('settings.integrations') }}" wire:navigate class="font-semibold underline">Settings → API Integration</a>,
                        then link it to a courier.
                    </div>
                    <div class="mt-4 flex justify-end"><button wire:click="$set('showCourierModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Close</button></div>
                @else
                    <form wire:submit="dispatchToCourier" class="mt-4 space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Choose courier</label>
                            <div class="mt-2 space-y-2">
                                @foreach ($sendCouriers as $c)
                                    <label class="flex cursor-pointer items-center justify-between rounded-lg border p-3 text-sm {{ (int) $sendCourierId === $c['id'] ? 'border-green-400 bg-green-50' : 'border-slate-200 hover:bg-slate-50' }}">
                                        <span class="flex items-center gap-2">
                                            <input type="radio" wire:model.live="sendCourierId" value="{{ $c['id'] }}" class="text-green-600 focus:ring-green-500">
                                            <span class="font-medium text-slate-800">{{ $c['name'] }}</span>
                                        </span>
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">via {{ $c['provider'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('sendCourierId') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="block text-sm font-medium text-slate-700">COD amount</label><input type="number" step="0.01" wire:model="sendCod" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                            <div><label class="block text-sm font-medium text-slate-700">Courier charge</label><input type="number" step="0.01" wire:model="sendCharge" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" wire:click="$set('showCourierModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                            <button type="submit" wire:loading.attr="disabled" class="rounded-md bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50">
                                <span wire:loading.remove wire:target="dispatchToCourier">Send to Courier</span><span wire:loading wire:target="dispatchToCourier">Sending…</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
</div>
