@php
    $kpis = [
        ['pending', 'Pending', 'bg-amber-500'],
        ['no_response', 'No Response', 'bg-red-500'],
        ['follow_up_01', 'Follow Up 01', 'bg-orange-400'],
        ['follow_up_02', 'Follow Up 02', 'bg-orange-500'],
        ['follow_up_03', 'Follow Up 03', 'bg-orange-600'],
        ['hold', 'Hold (with note)', 'bg-slate-400'],
        ['overdue', 'Overdue Follow-ups', 'bg-rose-500'],
    ];
    $stageList = [
        ['all', 'All Follow-ups'],
        ['pending', 'Pending Orders'],
        ['no_response', 'No Response'],
        ['follow_up_01', 'Follow Up 01'],
        ['follow_up_02', 'Follow Up 02'],
        ['follow_up_03', 'Follow Up 03'],
        ['hold', 'Hold Orders'],
        ['today', "Today's Follow-ups"],
        ['overdue', 'Overdue Follow-ups'],
    ];
    $rel = function ($dt) {
        if (! $dt) return null;
        $label = $dt->isToday() ? 'Today, '.$dt->format('h:i A') : $dt->format('d M, h:i A');
        $sub = $dt->isPast() ? 'Overdue by '.$dt->diffForHumans(null, true) : 'in '.$dt->diffForHumans(null, true);
        return [$label, $sub, $dt->isPast()];
    };
@endphp
<div>
    @if (session('saved'))
        <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif
    @if (session('info'))
        <div class="mb-4 rounded-md bg-blue-50 p-3 text-sm text-blue-700">{{ session('info') }}</div>
    @endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">{{ $b2bScope ? 'B2B Follow-up' : 'Follow-up Center' }}</h1>
            <p class="text-sm text-slate-500">{{ $b2bScope ? 'Follow up B2B wholesale orders' : 'Manage and follow up customer orders to increase confirmation and sales' }}</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ Route::has('settings.company') ? route('settings.company') : '#' }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3a1.7 1.7 0 013.4 0 1.7 1.7 0 002.6 1 1.7 1.7 0 012.4 2.4 1.7 1.7 0 001 2.6 1.7 1.7 0 010 3.4 1.7 1.7 0 00-1 2.6 1.7 1.7 0 01-2.4 2.4 1.7 1.7 0 00-2.6 1 1.7 1.7 0 01-3.4 0 1.7 1.7 0 00-2.6-1 1.7 1.7 0 01-2.4-2.4 1.7 1.7 0 00-1-2.6 1.7 1.7 0 010-3.4 1.7 1.7 0 001-2.6A1.7 1.7 0 017.7 5.3a1.7 1.7 0 002.6-1zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                Follow-up Settings
            </a>
            <button wire:click="startFollowUp" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.3a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.52 5.52l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z"/></svg>
                Start Follow-up
            </button>
        </div>
    </div>

    @if ($b2bScope)<x-b2b-nav active="followups" />@endif

    {{-- KPI cards --}}
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-4 xl:grid-cols-7">
        @foreach ($kpis as [$key, $label, $bar])
            @php $count = $stages[$key]; $pct = round($count / $stages['total'] * 100, 1); @endphp
            <button wire:click="setQueue('{{ $key }}')" class="rounded-xl bg-white p-4 text-left ring-1 transition {{ $queue === $key ? 'ring-2 ring-blue-400' : 'ring-slate-200 hover:ring-blue-300' }}">
                <div class="flex items-center justify-between">
                    <span class="flex h-7 w-7 items-center justify-center rounded-full {{ $bar }} text-white">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </span>
                </div>
                <div class="mt-2 text-xs font-medium text-slate-500">{{ $label }}</div>
                <div class="flex items-baseline gap-1.5"><span class="text-xl font-bold tabular-nums text-slate-800">{{ $count }}</span><span class="text-[11px] text-slate-400">{{ $pct }}%</span></div>
                <div class="mt-2 h-1 overflow-hidden rounded-full bg-slate-100"><div class="h-full {{ $bar }}" style="width: {{ min(100, max($count > 0 ? 4 : 0, $pct)) }}%"></div></div>
            </button>
        @endforeach
    </div>

    <div class="flex flex-col gap-5 xl:flex-row">
        {{-- Left: stages + quick actions --}}
        <aside class="w-full shrink-0 space-y-4 xl:w-56">
            <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                <h3 class="mb-2 text-sm font-semibold text-slate-800">Follow-up Stages</h3>
                <div class="space-y-0.5">
                    @foreach ($stageList as $i => [$key, $label])
                        @if ($i === 7)<div class="my-2 border-t border-slate-100"></div>@endif
                        <button wire:click="setQueue('{{ $key }}')" class="flex w-full items-center justify-between rounded-lg px-2.5 py-2 text-sm {{ $queue === $key ? 'bg-blue-50 font-medium text-blue-700' : 'text-slate-600 hover:bg-slate-50' }}">
                            <span>{{ $label }}</span>
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $queue === $key ? 'bg-blue-100 text-blue-700' : 'bg-slate-100 text-slate-500' }}">{{ $stages[$key] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                <h3 class="mb-2 text-sm font-semibold text-slate-800">Quick Actions</h3>
                <div class="space-y-1">
                    <button wire:click="quickAction('autocall')" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-blue-50 text-blue-600">📞</span>
                        <span><span class="block font-medium text-slate-700">Auto Call</span><span class="block text-[11px] text-slate-400">Start automatic calling</span></span>
                    </button>
                    <button wire:click="quickAction('sms')" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-slate-600">💬</span>
                        <span><span class="block font-medium text-slate-700">Send SMS</span><span class="block text-[11px] text-slate-400">Send follow-up SMS</span></span>
                    </button>
                    <button wire:click="quickAction('whatsapp')" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-green-50 text-green-600">🟢</span>
                        <span><span class="block font-medium text-slate-700">WhatsApp</span><span class="block text-[11px] text-slate-400">Send WhatsApp message</span></span>
                    </button>
                    <button wire:click="openBulk" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">⚙️</span>
                        <span><span class="block font-medium text-slate-700">Bulk Update</span><span class="block text-[11px] text-slate-400">Update multiple orders</span></span>
                    </button>
                    <button wire:click="export" class="flex w-full items-center gap-2.5 rounded-lg px-2.5 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-amber-50 text-amber-600">⬇️</span>
                        <span><span class="block font-medium text-slate-700">Export List</span><span class="block text-[11px] text-slate-400">Export follow-up list</span></span>
                    </button>
                </div>
            </div>
        </aside>

        {{-- Center: filters + table --}}
        <div class="min-w-0 flex-1">
            <div class="mb-3 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <select wire:model.live="queue" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($stageList as [$key, $label])<option value="{{ $key }}">{{ $label }}</option>@endforeach
                </select>
                <select wire:model.live="source" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Sources</option>
                    @foreach ($sources as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <select wire:model.live="paymentMethod" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Payment</option>
                    @foreach ($paymentMethods as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                </select>
                <select wire:model.live="courier" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All Couriers</option>
                    @foreach ($couriers as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach
                </select>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search order, customer, phone…" class="min-w-40 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div class="mb-3 flex items-center justify-between rounded-lg bg-blue-50/70 px-4 py-2.5 text-sm text-blue-800">
                <span>📅 You have <strong>{{ $todayCount }}</strong> follow-ups scheduled for today.</span>
                <span class="text-xs text-blue-500">Last updated: {{ now()->format('h:i A') }}</span>
            </div>

            <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-3"><input type="checkbox" wire:model.live="selectAll" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"></th>
                                <th class="px-3 py-3">Order ID</th>
                                <th class="px-3 py-3">Customer</th>
                                <th class="px-3 py-3">Stage</th>
                                <th class="px-3 py-3">Next Follow-up</th>
                                <th class="px-3 py-3">Last Action</th>
                                <th class="px-3 py-3">Source</th>
                                <th class="px-3 py-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($orders as $order)
                                @php $phone = $order->customer?->phone ?? $order->shipping_phone; $nf = $rel($order->next_follow_up_at); $la = $order->latestFollowUp; @endphp
                                <tr class="hover:bg-slate-50 {{ $selectedId === $order->id ? 'bg-blue-50/50' : '' }}">
                                    <td class="px-3 py-3"><input type="checkbox" wire:model.live="selected" value="{{ $order->id }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"></td>
                                    <td class="px-3 py-3">
                                        <button wire:click="selectOrder({{ $order->id }})" class="font-semibold text-slate-800 hover:text-blue-600">{{ $order->order_number }}</button>
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="text-slate-800">{{ $order->customer?->name ?? $order->b2bClient?->company_name ?? $order->shipping_name }}</div>
                                        <div class="text-xs text-slate-400">{{ $phone }}</div>
                                    </td>
                                    <td class="px-3 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium {{ $order->status->color() }}">{{ $order->status->label() }}</span></td>
                                    <td class="px-3 py-3">
                                        @if ($nf)
                                            <div class="text-slate-700">{{ $nf[0] }}</div>
                                            <div class="text-xs {{ $nf[2] ? 'text-red-500' : 'text-blue-500' }}">{{ $nf[1] }}</div>
                                        @else <span class="text-slate-400">—</span> @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if ($la)
                                            <div class="text-slate-600">{{ $la->outcome?->label() ?? 'Logged' }}</div>
                                            <div class="text-xs text-slate-400">{{ $la->created_at->format('d M, h:i A') }}</div>
                                        @else <span class="text-slate-400">—</span> @endif
                                    </td>
                                    <td class="px-3 py-3"><x-source-icon :source="$order->source" :showLabel="false" /></td>
                                    <td class="px-3 py-3">
                                        <div class="flex items-center justify-end gap-1 text-slate-400">
                                            @if ($phone)
                                                <a href="tel:{{ $phone }}" title="Call" class="rounded p-1 hover:bg-blue-50 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.3a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.52 5.52l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z"/></svg></a>
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $phone) }}" target="_blank" title="WhatsApp" class="rounded p-1 hover:bg-green-50 hover:text-green-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21l1.6-4A8 8 0 1112 20a8 8 0 01-4-1L3 21z"/></svg></a>
                                            @endif
                                            @can('followups.manage')
                                                <button wire:click="openModal({{ $order->id }})" title="Log follow-up" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z"/></svg></button>
                                            @endcan
                                            <button wire:click="selectOrder({{ $order->id }})" title="Details" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h.01M12 12h.01M19 12h.01"/></svg></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No orders in this queue.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500">
                        <span>Show</span>
                        <select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>10</option><option>25</option><option>50</option></select>
                    </div>
                    <div>{{ $orders->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Right: detail drawer --}}
        @if ($selectedOrder)
            <aside class="w-full shrink-0 xl:w-80" x-data="{ tab: 'overview' }">
                <div class="rounded-xl bg-white ring-1 ring-slate-200">
                    <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                        <div class="flex items-center gap-2">
                            <h2 class="text-sm font-bold text-slate-900">Order {{ $selectedOrder->order_number }}</h2>
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $selectedOrder->status->color() }}">{{ $selectedOrder->status->label() }}</span>
                        </div>
                        <button wire:click="closeDrawer" class="rounded p-1 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <div class="flex gap-0.5 overflow-x-auto border-b border-slate-100 px-2">
                        @foreach (['overview' => 'Overview', 'timeline' => 'Timeline', 'notes' => 'Notes ('.$selectedOrder->followUps->count().')', 'items' => 'Items ('.$selectedOrder->items->count().')'] as $key => $label)
                            <button @click="tab='{{ $key }}'" :class="tab==='{{ $key }}' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'" class="whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-medium">{{ $label }}</button>
                        @endforeach
                    </div>

                    <div class="max-h-[60vh] overflow-y-auto p-4">
                        <div x-show="tab==='overview'" class="space-y-4">
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Customer Information</h3>
                                <div class="mt-1.5 text-sm">
                                    <div class="font-medium text-slate-800">{{ $selectedOrder->customer?->name ?? $selectedOrder->b2bClient?->company_name ?? $selectedOrder->shipping_name }}</div>
                                    <div class="text-slate-500">{{ $selectedOrder->customer?->phone ?? $selectedOrder->shipping_phone }}</div>
                                    @if ($selectedOrder->customer?->email)<div class="text-slate-500">{{ $selectedOrder->customer->email }}</div>@endif
                                    @if ($selectedOrder->shipping_city)<div class="text-slate-500">{{ $selectedOrder->shipping_city }}</div>@endif
                                </div>
                            </div>
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Order Information</h3>
                                <dl class="mt-1.5 space-y-1 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Order Date</dt><dd class="text-slate-700">{{ $selectedOrder->created_at->format('d M Y, h:i A') }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Order Amount</dt><dd class="text-slate-700">৳{{ number_format((float) $selectedOrder->total, 0) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Payment</dt><dd class="text-slate-700">{{ $selectedOrder->payment_method?->label() ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Source</dt><dd><x-source-icon :source="$selectedOrder->source" /></dd></div>
                                    @if ($selectedOrder->courier_name)<div class="flex justify-between"><dt class="text-slate-500">Courier</dt><dd class="text-slate-700">{{ $selectedOrder->courier_name }}</dd></div>@endif
                                </dl>
                            </div>
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Follow-up Information</h3>
                                <dl class="mt-1.5 space-y-1 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Stage</dt><dd><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $selectedOrder->status->color() }}">{{ $selectedOrder->status->label() }}</span></dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Next Follow-up</dt><dd class="text-right text-slate-700">{{ $selectedOrder->next_follow_up_at?->format('d M, h:i A') ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Follow-up Count</dt><dd class="text-slate-700">{{ $selectedOrder->followUps->count() }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Last Action</dt><dd class="text-slate-700">{{ $selectedOrder->latestFollowUp?->outcome?->label() ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Assigned To</dt><dd class="text-slate-700">{{ $selectedOrder->assignee?->name ?? 'Unassigned' }}</dd></div>
                                </dl>
                            </div>
                        </div>

                        <div x-show="tab==='timeline'" x-cloak class="space-y-3">
                            @forelse ($selectedOrder->statusHistories as $h)
                                <div class="flex gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-blue-500"></span>
                                    <div><div class="text-sm font-medium text-slate-700">{{ $h->to_status?->label() }}</div>@if($h->note)<div class="text-xs text-slate-500">{{ $h->note }}</div>@endif<div class="text-[11px] text-slate-400">{{ $h->user?->name ? $h->user->name.' · ' : '' }}{{ $h->created_at->format('d M, h:i A') }}</div></div>
                                </div>
                            @empty <p class="text-sm text-slate-400">No history.</p> @endforelse
                        </div>

                        <div x-show="tab==='notes'" x-cloak class="space-y-3">
                            @forelse ($selectedOrder->followUps->sortByDesc('created_at') as $f)
                                <div class="rounded-lg border border-slate-100 p-2.5 text-sm">
                                    <div class="flex justify-between"><span class="font-medium text-slate-700">{{ $f->outcome?->label() }}</span><span class="text-[11px] text-slate-400">{{ $f->created_at->format('d M, h:i A') }}</span></div>
                                    @if($f->call_note)<div class="mt-1 text-slate-600">{{ $f->call_note }}</div>@endif
                                    @if($f->customer_response)<div class="mt-0.5 text-xs text-slate-400">Response: {{ $f->customer_response }}</div>@endif
                                </div>
                            @empty <p class="text-sm text-slate-400">No notes yet.</p> @endforelse
                        </div>

                        <div x-show="tab==='items'" x-cloak class="space-y-2">
                            @foreach ($selectedOrder->items as $item)
                                <div class="flex items-center justify-between rounded-lg border border-slate-100 p-2.5 text-sm">
                                    <div><div class="font-medium text-slate-800">{{ $item->product_name }}</div><div class="text-xs text-slate-400">{{ collect([$item->color, $item->size])->filter()->implode(' / ') }}</div></div>
                                    <div class="text-right text-slate-700">{{ $item->quantity }} × ৳{{ number_format((float) $item->unit_price, 0) }}</div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-2 border-t border-slate-100 p-3">
                        @php $dphone = $selectedOrder->customer?->phone ?? $selectedOrder->shipping_phone; @endphp
                        <div class="grid grid-cols-2 gap-2">
                            <a href="tel:{{ $dphone }}" class="flex items-center justify-center gap-1.5 rounded-lg bg-green-600 py-2 text-sm font-semibold text-white hover:bg-green-700">Call Now</a>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', (string) $dphone) }}" target="_blank" class="flex items-center justify-center gap-1.5 rounded-lg border border-green-600 py-2 text-sm font-semibold text-green-700 hover:bg-green-50">WhatsApp</a>
                        </div>
                        @can('followups.manage')
                            <button wire:click="openModal({{ $selectedOrder->id }})" class="w-full rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700">Log Follow-up</button>
                        @endcan
                    </div>
                </div>
            </aside>
        @endif
    </div>

    {{-- Log follow-up modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Log follow-up</h3>
                <form wire:submit="logFollowUp" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Call outcome *</label>
                        <select wire:model="outcome" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Select…</option>
                            @foreach ($outcomes as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                        @error('outcome') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Call note</label>
                        <textarea wire:model="call_note" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Customer response</label>
                        <textarea wire:model="customer_response" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Move to status</label>
                            <select wire:model="status_after" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                                <option value="">Keep current</option>
                                @foreach ($followUpStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Next follow-up</label>
                            <input type="datetime-local" wire:model="next_follow_up_at" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Moving to <strong>Hold</strong> or <strong>Cancel</strong> uses the call note as the required reason.</p>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save follow-up</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Bulk update modal --}}
    @if ($showBulkModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Bulk update {{ count($selected) }} orders</h3>
                <form wire:submit="applyBulk" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Move to stage</label>
                        <select wire:model="bulkStatus" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            <option value="">Keep current</option>
                            @foreach ($followUpStatuses as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Set next follow-up</label>
                        <input type="datetime-local" wire:model="bulkNextFollowUp" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showBulkModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Apply</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
