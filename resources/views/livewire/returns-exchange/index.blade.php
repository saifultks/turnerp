@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $money = fn ($v) => $tk.number_format((float) $v, 0);
    $typeBadge = ['return' => 'bg-rose-100 text-rose-700', 'exchange' => 'bg-purple-100 text-purple-700'];
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Returns &amp; Exchange</h1><p class="text-sm text-slate-500">Manage return and exchange requests efficiently</p></div>
        <div class="flex items-center gap-2">
            <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export</button>
            <a href="{{ route('returns.reasons') }}" wire:navigate class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Reasons</a>
            @can('returns.manage')<button wire:click="openCreate" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>New Return / Exchange</button>@endcan
        </div>
    </div>

    {{-- KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat-card label="Total Requests" :value="number_format($kpis['total'])" iconBg="bg-violet-500" iconPath="M4 4v5h5M4 9a8 8 0 1116 0" />
        <x-stat-card label="Pending" :value="$kpis['pending']" iconBg="bg-amber-500" iconPath="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" :deltaLabel="$kpis['pct']($kpis['pending']).'% of total'" />
        <x-stat-card label="Approved" :value="$kpis['approved']" iconBg="bg-blue-500" iconPath="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" :deltaLabel="$kpis['pct']($kpis['approved']).'% of total'" />
        <x-stat-card label="Completed" :value="$kpis['completed']" iconBg="bg-green-500" iconPath="M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0" :deltaLabel="$kpis['pct']($kpis['completed']).'% of total'" />
        <x-stat-card label="Rejected" :value="$kpis['rejected']" iconBg="bg-red-500" iconPath="M6 18L18 6M6 6l12 12" :deltaLabel="$kpis['pct']($kpis['rejected']).'% of total'" />
    </div>

    {{-- Filters --}}
    <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search request, order, customer…" class="min-w-44 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <select wire:model.live="statusFilter" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Status</option>@foreach ($statuses as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
        <select wire:model.live="reasonFilter" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Reasons</option>@foreach ($reasons as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach</select>
        <button wire:click="resetFilters" class="rounded-md bg-slate-100 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200">Reset</button>
    </div>

    <div class="flex flex-col gap-5 xl:flex-row">
        <div class="min-w-0 flex-1">
            {{-- Tabs --}}
            <div class="mb-3 flex flex-wrap gap-2">
                @foreach (['all' => 'All Requests', 'returns' => 'Return Requests', 'exchanges' => 'Exchange Requests', 'refunds' => 'Refunds'] as $key => $label)
                    <button wire:click="setTab('{{ $key }}')" class="inline-flex items-center gap-2 rounded-lg px-3.5 py-1.5 text-sm font-medium {{ $tab === $key ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">
                        {{ $label }} <span class="rounded-full px-1.5 text-xs {{ $tab === $key ? 'bg-blue-500' : 'bg-slate-100 text-slate-500' }}">{{ $tabCounts[$key] }}</span>
                    </button>
                @endforeach
            </div>

            {{-- Table --}}
            <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                            <th class="px-4 py-3">Request ID</th><th class="px-4 py-3">Order</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Items</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Requested On</th><th class="px-4 py-3 text-right">Action</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rows as $r)
                                <tr class="hover:bg-slate-50 {{ ($selType === $r['kind'] && $selId === $r['id']) ? 'bg-blue-50/50' : '' }}">
                                    <td class="px-4 py-3 font-medium text-slate-700">#{{ $r['code'] }}</td>
                                    <td class="px-4 py-3 text-slate-500">{{ $r['order']?->order_number ?? '—' }}</td>
                                    <td class="px-4 py-3"><div class="text-slate-800">{{ $r['order']?->customer?->name ?? $r['order']?->shipping_name ?? '—' }}</div><div class="text-xs text-slate-400">{{ $r['order']?->customer?->email }}</div></td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $typeBadge[$r['kind']] }}">{{ ucfirst($r['kind']) }}</span></td>
                                    <td class="px-4 py-3"><div class="text-slate-700">{{ $r['items'] }}</div><div class="text-xs text-slate-400">Qty: {{ $r['qty'] }}</div></td>
                                    <td class="px-4 py-3 text-slate-600">{{ $r['reason'] ?? '—' }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $r['status']->color() }}">{{ $r['status']->label() }}</span></td>
                                    <td class="px-4 py-3 text-slate-500">{{ $r['created_at']->format('d M Y') }}<div class="text-xs text-slate-400">{{ $r['created_at']->format('h:i A') }}</div></td>
                                    <td class="px-4 py-3 text-right"><button wire:click="selectRequest('{{ $r['kind'] }}', {{ $r['id'] }})" title="View" class="rounded p-1 text-slate-400 hover:bg-slate-100 hover:text-blue-600"><svg class="h-4 w-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg></button></td>
                                </tr>
                            @empty<tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No requests found.</td></tr>@endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500"><span>Show</span><select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>10</option><option>25</option><option>50</option></select></div>
                    <div>{{ $rows->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Detail drawer --}}
        @if ($selected)
            @php $isReturn = $selType === 'return'; @endphp
            <aside class="w-full shrink-0 xl:w-96">
                <div class="rounded-xl bg-white ring-1 ring-slate-200">
                    <div class="flex items-start justify-between border-b border-slate-100 p-4">
                        <div>
                            <div class="flex items-center gap-2"><h2 class="text-base font-bold text-slate-900">#{{ $selected->code }}</h2><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $selected->status->color() }}">{{ $selected->status->label() }}</span></div>
                            <p class="text-xs text-slate-400">{{ $isReturn ? 'Return Request' : 'Exchange Request' }}</p>
                        </div>
                        <button wire:click="closeDrawer" class="rounded p-1 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <div class="max-h-[62vh] space-y-4 overflow-y-auto p-4">
                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Customer Information</h3>
                            <div class="mt-1.5 text-sm">
                                <div class="font-medium text-slate-800">{{ $selected->order?->customer?->name ?? $selected->order?->shipping_name ?? '—' }}</div>
                                <div class="text-slate-500">{{ $selected->order?->customer?->email }}</div>
                                <div class="text-slate-500">{{ $selected->order?->customer?->phone ?? $selected->order?->shipping_phone }}</div>
                            </div>
                        </div>
                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Order Information</h3>
                            <dl class="mt-1.5 space-y-1 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Order ID</dt><dd class="text-slate-700">{{ $selected->order?->order_number ?? '—' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Order Date</dt><dd class="text-slate-700">{{ $selected->order?->created_at->format('M j, Y') }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Payment Method</dt><dd class="text-slate-700">{{ $selected->order?->payment_method?->label() ?? '—' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Total Amount</dt><dd class="font-medium text-slate-800">{{ $money($selected->order?->total ?? 0) }}</dd></div>
                            </dl>
                            @if ($selected->order)<a href="{{ route('orders.edit', $selected->order) }}" wire:navigate class="mt-2 inline-block rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100">View Order Details →</a>@endif
                        </div>
                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Request Information</h3>
                            <dl class="mt-1.5 space-y-1 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Requested On</dt><dd class="text-slate-700">{{ $selected->created_at->format('M j, Y h:i A') }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Request Type</dt><dd class="text-slate-700">{{ ucfirst($selType) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Reason</dt><dd class="text-slate-700">{{ $selected->reason ?? '—' }}</dd></div>
                            </dl>
                            @if ($selected->notes ?? false)<div class="mt-1.5 text-sm"><div class="text-slate-500">Additional Note</div><div class="text-slate-600">{{ $selected->notes }}</div></div>@endif
                        </div>
                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Items</h3>
                            @if ($isReturn)
                                @if ($selected->variant)
                                    <div class="mt-1.5 flex items-center justify-between rounded-lg border border-slate-100 p-2.5 text-sm">
                                        <div><div class="font-medium text-slate-800">{{ $selected->variant->product->name }}</div><div class="text-xs text-slate-400">{{ $selected->variant->sku }} · {{ $selected->variant->label() }}</div></div>
                                        <div class="text-right text-slate-700">{{ $money($selected->variant->effectivePrice()) }} × {{ $selected->quantity }}</div>
                                    </div>
                                @else<p class="mt-1.5 text-sm text-slate-400">No item linked.</p>@endif
                                @if ((float) $selected->refund_amount > 0)<div class="mt-1.5 text-sm text-slate-600">Refund: <strong>{{ $money($selected->refund_amount) }}</strong></div>@endif
                            @else
                                <div class="mt-1.5 space-y-1 text-sm">
                                    <div class="rounded-lg border border-slate-100 p-2.5"><span class="text-xs text-rose-500">Return</span><div class="text-slate-700">{{ $selected->oldVariant ? $selected->oldVariant->product->name.' · '.$selected->oldVariant->label() : '—' }}</div></div>
                                    <div class="rounded-lg border border-slate-100 p-2.5"><span class="text-xs text-green-600">New</span><div class="text-slate-700">{{ $selected->newVariant ? $selected->newVariant->product->name.' · '.$selected->newVariant->label() : '—' }}</div></div>
                                    @if ((float) $selected->adjustment_amount != 0)<div class="text-slate-600">Adjustment: <strong>{{ $money($selected->adjustment_amount) }}</strong></div>@endif
                                </div>
                            @endif
                        </div>
                        <div>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Status History</h3>
                            <div class="mt-2 space-y-2.5">
                                @forelse ($selected->events->sortBy('created_at') as $ev)
                                    <div class="flex gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 rounded-full {{ $ev->type === 'note' ? 'bg-slate-300' : 'bg-blue-500' }}"></span>
                                        <div class="text-sm"><div class="text-slate-700">{{ $ev->type === 'note' ? $ev->body : ucfirst(\App\Enums\RmaStatus::tryFrom($ev->status)?->label() ?? $ev->status) }}</div><div class="text-[11px] text-slate-400">{{ $ev->user?->name ? $ev->user->name.' · ' : '' }}{{ $ev->created_at->format('M j, Y h:i A') }}</div></div>
                                    </div>
                                @empty
                                    <div class="flex gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-blue-500"></span><div class="text-sm"><div class="text-slate-700">Requested</div><div class="text-[11px] text-slate-400">{{ $selected->created_at->format('M j, Y h:i A') }}</div></div></div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Actions --}}
                    @can('returns.manage')
                        <div class="space-y-2 border-t border-slate-100 p-3">
                            @if ($selected->status->value === 'requested')
                                <div class="grid grid-cols-2 gap-2">
                                    <button wire:click="advanceStatus('approved')" class="rounded-lg bg-green-600 py-2 text-sm font-semibold text-white hover:bg-green-700">Approve Request</button>
                                    <button wire:click="advanceStatus('rejected')" wire:confirm="Reject this request?" class="rounded-lg border border-red-300 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Reject Request</button>
                                </div>
                            @elseif ($selected->status->value === 'approved')
                                <div class="grid grid-cols-2 gap-2">
                                    <button wire:click="advanceStatus('completed')" class="rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700">Mark Completed</button>
                                    <button wire:click="advanceStatus('rejected')" wire:confirm="Reject this request?" class="rounded-lg border border-red-300 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Reject</button>
                                </div>
                            @endif
                            <div class="flex gap-2">
                                <input type="text" wire:model="noteBody" wire:keydown.enter="addNote" placeholder="Add a note…" class="flex-1 rounded-md border-slate-300 text-sm shadow-sm">
                                <button wire:click="addNote" class="rounded-md border border-slate-200 px-3 py-1.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Add Note</button>
                            </div>
                            @error('noteBody')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endcan
                </div>
            </aside>
        @endif
    </div>

    {{-- Create modal --}}
    @if ($showCreate)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Request</h3>
                <form wire:submit="saveCreate" class="mt-4 space-y-4">
                    <div class="flex gap-2">
                        <label class="flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg border p-2 text-sm {{ $newType === 'return' ? 'border-rose-400 bg-rose-50 text-rose-700' : 'border-slate-200' }}"><input type="radio" wire:model.live="newType" value="return" class="hidden"> Return</label>
                        <label class="flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-lg border p-2 text-sm {{ $newType === 'exchange' ? 'border-purple-400 bg-purple-50 text-purple-700' : 'border-slate-200' }}"><input type="radio" wire:model.live="newType" value="exchange" class="hidden"> Exchange</label>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Order *</label><select wire:model="cOrderId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($orders as $o)<option value="{{ $o->id }}">{{ $o->order_number }} — {{ $o->shipping_name }}</option>@endforeach</select>@error('cOrderId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>

                    @if ($newType === 'return')
                        <div><label class="block text-sm font-medium text-slate-700">Item</label><select wire:model="cVariantId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">— optional —</option>@foreach ($variants as $v)<option value="{{ $v->id }}">{{ $v->product->name }} — {{ $v->label() }}</option>@endforeach</select></div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="block text-sm font-medium text-slate-700">Quantity</label><input type="number" min="1" wire:model="cQty" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                            <div><label class="block text-sm font-medium text-slate-700">Refund amount</label><input type="number" step="0.01" wire:model="cRefund" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        </div>
                        <div><label class="block text-sm font-medium text-slate-700">Product condition</label><input type="text" wire:model="cCondition" placeholder="Unused / Damaged" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="cRestock" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"> Restock on completion</label>
                    @else
                        <div><label class="block text-sm font-medium text-slate-700">Old item (returning)</label><select wire:model="cVariantId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($variants as $v)<option value="{{ $v->id }}">{{ $v->product->name }} — {{ $v->label() }}</option>@endforeach</select></div>
                        <div><label class="block text-sm font-medium text-slate-700">New item (sending)</label><select wire:model="cNewVariantId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($variants as $v)<option value="{{ $v->id }}">{{ $v->product->name }} — {{ $v->label() }}</option>@endforeach</select></div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="block text-sm font-medium text-slate-700">Quantity</label><input type="number" min="1" wire:model="cQty" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                            <div><label class="block text-sm font-medium text-slate-700">Price adjustment</label><input type="number" step="0.01" wire:model="cAdjustment" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        </div>
                    @endif
                    <div><label class="block text-sm font-medium text-slate-700">Reason</label><input type="text" list="rmaReasons" wire:model="cReason" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><datalist id="rmaReasons">@foreach ($reasons as $r)<option value="{{ $r }}">@endforeach</datalist></div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showCreate', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Create</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
