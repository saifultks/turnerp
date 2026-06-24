@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Courier</h1><p class="text-sm text-slate-500">Shipments &amp; courier management</p></div>
        @can('couriers.manage')<button wire:click="openCreate" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>New Shipment</button>@endcan
    </div>

    <x-courier-nav active="tracking" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-5">
        <x-stat-card label="Total Shipments" :value="$kpis['total']" iconBg="bg-blue-500" iconPath="M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0" />
        <x-stat-card label="In Transit" :value="$kpis['in_transit']" iconBg="bg-amber-500" iconPath="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Delivered" :value="$kpis['delivered']" iconBg="bg-green-500" iconPath="M5 13l4 4L19 7" />
        <x-stat-card label="COD Pending" :value="$tk.number_format($kpis['cod_pending'], 0)" iconBg="bg-fuchsia-500" iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        <x-stat-card label="Courier Charges" :value="$tk.number_format($kpis['charges'], 0)" iconBg="bg-slate-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
    </div>

    <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search tracking, order…" class="min-w-44 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <select wire:model.live="courier" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Couriers</option>@foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
        <select wire:model.live="status" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Status</option>@foreach ($statuses as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Order</th><th class="px-4 py-3">Courier</th><th class="px-4 py-3">Tracking</th><th class="px-4 py-3 text-right">COD</th><th class="px-4 py-3 text-right">Collected</th><th class="px-4 py-3 text-right">Charge</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($shipments as $s)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3"><div class="font-medium text-slate-800">{{ $s->order?->order_number }}</div><div class="text-xs text-slate-400">{{ $s->order?->customer?->name ?? $s->order?->shipping_name }}</div></td>
                            <td class="px-4 py-3 text-slate-600">{{ $s->courier?->name ?? '—' }}</td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ $s->tracking_number ?? '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ $tk }}{{ number_format((float) $s->cod_amount, 0) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ (float) $s->collected_amount > 0 ? $tk.number_format((float) $s->collected_amount, 0) : '—' }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-500">{{ $tk }}{{ number_format((float) $s->courier_charge, 0) }}</td>
                            <td class="px-4 py-3"><span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $s->status->color() }}">{{ $s->status->label() }}</span></td>
                            <td class="px-4 py-3 text-right">@can('couriers.manage')<button wire:click="openStatus({{ $s->id }})" class="text-xs font-medium text-blue-600 hover:text-blue-800">Update</button>@endcan</td>
                        </tr>
                    @empty<tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No shipments yet.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        <div class="flex items-center justify-between border-t border-slate-100 px-4 py-3"><div class="flex items-center gap-2 text-sm text-slate-500"><span>Show</span><select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>15</option><option>30</option><option>50</option></select></div><div>{{ $shipments->links() }}</div></div>
    </div>

    {{-- Create modal --}}
    @if ($showCreate)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Shipment</h3>
                <form wire:submit="createShipment" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Order</label><select wire:model.live="orderId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($shippableOrders as $o)<option value="{{ $o->id }}">{{ $o->order_number }} — {{ $o->shipping_name }}</option>@endforeach</select>@error('orderId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Courier</label><select wire:model.live="courierId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>@error('courierId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">COD amount</label><input type="number" step="0.01" wire:model="codAmount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Courier charge</label><input type="number" step="0.01" wire:model="charge" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Tracking number</label><input type="text" wire:model="tracking" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showCreate', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Create</button></div>
                </form>
            </div>
        </div>
    @endif

    {{-- Status modal --}}
    @if ($showStatus)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Update Shipment</h3>
                <form wire:submit="updateStatus" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Status</label><select wire:model.live="newStatus" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@foreach ($statuses as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                    @if ($newStatus === \App\Enums\ShipmentStatus::Delivered->value)
                        <div><label class="block text-sm font-medium text-slate-700">Collected amount</label><input type="number" step="0.01" wire:model="collected" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    @endif
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showStatus', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Update</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
