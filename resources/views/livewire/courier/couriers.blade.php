@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $money = fn ($v) => $tk.number_format((float) $v, 0);
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Courier Management</h1><p class="text-sm text-slate-500">Manage all couriers, tracking and delivery performance</p></div>
        @can('couriers.manage')<button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add New Courier</button>@endcan
    </div>

    <x-courier-nav active="couriers" />

    {{-- KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat-card label="Total Couriers" :value="$kpis['total']" iconBg="bg-blue-500" iconPath="M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0" deltaLabel="Active couriers" />
        <x-stat-card label="Active Couriers" :value="$kpis['active']" iconBg="bg-green-500" iconPath="M5 13l4 4L19 7" :deltaLabel="$kpis['active_pct'].'% of total'" />
        <x-stat-card label="Total Shipments" :value="number_format($kpis['shipments'])" iconBg="bg-violet-500" iconPath="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        <x-stat-card label="Delivered" :value="number_format($kpis['delivered'])" iconBg="bg-amber-500" iconPath="M5 13l4 4L19 7" :deltaLabel="$kpis['success_pct'].'% success'" />
        <x-stat-card label="Total COD" :value="$money($kpis['cod'])" iconBg="bg-red-500" iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
    </div>

    <div class="flex flex-col gap-5 xl:flex-row">
        <div class="min-w-0 flex-1">
            {{-- Filters --}}
            <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search courier, company, website…" class="min-w-44 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <select wire:model.live="status" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
                <select wire:model.live="serviceType" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Service Type</option>@foreach ($serviceTypes as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>
                <button wire:click="resetFilters" class="rounded-md bg-slate-100 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200">Reset</button>
            </div>

            {{-- Table --}}
            <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                            <th class="px-4 py-3">Courier</th><th class="px-4 py-3">Service</th><th class="px-4 py-3">Coverage</th><th class="px-4 py-3">Contact</th><th class="px-4 py-3">COD</th><th class="px-4 py-3">Delivery</th><th class="px-4 py-3">API</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($couriers as $c)
                                <tr class="hover:bg-slate-50 {{ $selectedId === $c->id ? 'bg-blue-50/50' : '' }}">
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">{{ strtoupper(substr($c->name, 0, 2)) }}</span>
                                            <div><button wire:click="selectCourier({{ $c->id }})" class="font-medium text-slate-800 hover:text-blue-600">{{ $c->name }}</button><div class="text-xs text-slate-400">{{ $c->website ?? '—' }}</div></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $c->service_type?->color() }}">{{ $c->service_type?->label() }}</span></td>
                                    <td class="px-4 py-3 text-slate-600">{{ $c->coverage_area ?? '—' }}</td>
                                    <td class="px-4 py-3"><div class="text-slate-700">{{ $c->phone ?? '—' }}</div><div class="text-xs text-slate-400">{{ $c->email }}</div></td>
                                    <td class="px-4 py-3">@if($c->cod_support)<span class="text-green-600">✓ Yes</span>@else<span class="text-red-500">✕ No</span>@endif</td>
                                    <td class="px-4 py-3 text-slate-600">{{ $c->delivery_time ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        @if ($c->integration && $c->integration->status === 'connected')<span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700">Connected</span>
                                        @elseif ($c->integration)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-700">Configured</span>
                                        @else<span class="text-xs text-slate-300">—</span>@endif
                                    </td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $c->is_active ? 'bg-green-100 text-green-700' : 'bg-rose-100 text-rose-700' }}">{{ $c->is_active ? 'Active' : 'Inactive' }}</span></td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1 text-slate-400">
                                            <button wire:click="selectCourier({{ $c->id }})" title="View" class="rounded p-1 hover:bg-slate-100 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg></button>
                                            @can('couriers.manage')
                                                <button wire:click="edit({{ $c->id }})" title="Edit" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z"/></svg></button>
                                                <button wire:click="connectApi({{ $c->id }})" title="Connect API" class="rounded p-1 hover:bg-blue-50 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></button>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty<tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No couriers yet.</td></tr>@endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500"><span>Show</span><select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>10</option><option>25</option><option>50</option></select></div>
                    <div>{{ $couriers->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Detail drawer --}}
        @if ($selected)
            <aside class="w-full shrink-0 xl:w-96" x-data="{ tab: 'overview' }">
                <div class="rounded-xl bg-white ring-1 ring-slate-200">
                    <div class="flex items-start justify-between border-b border-slate-100 p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-sm font-bold text-slate-500">{{ strtoupper(substr($selected->name, 0, 2)) }}</span>
                            <div>
                                <div class="flex items-center gap-2"><h2 class="text-base font-bold text-slate-900">{{ $selected->name }}</h2><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $selected->is_active ? 'bg-green-100 text-green-700' : 'bg-rose-100 text-rose-700' }}">{{ $selected->is_active ? 'Active' : 'Inactive' }}</span></div>
                                <div class="text-xs text-slate-400">{{ $selected->website }}</div>
                                <span class="mt-1 inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $selected->service_type?->color() }}">{{ $selected->service_type?->label() }} Service</span>
                            </div>
                        </div>
                        <button wire:click="closeDrawer" class="rounded p-1 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <div class="border-b border-slate-100 px-4 py-3 text-xs text-slate-500">
                        <div>📞 {{ $selected->phone ?? '—' }}</div>
                        <div>✉️ {{ $selected->email ?? '—' }}</div>
                        @if($selected->address)<div>📍 {{ $selected->address }}</div>@endif
                        <div class="mt-1 text-slate-400">Joined: {{ $selected->created_at->format('M j, Y') }}</div>
                    </div>

                    <div class="flex gap-0.5 overflow-x-auto border-b border-slate-100 px-2">
                        @foreach (['overview' => 'Overview', 'services' => 'Services', 'performance' => 'Performance', 'cod' => 'COD'] as $key => $label)
                            <button @click="tab='{{ $key }}'" :class="tab==='{{ $key }}' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'" class="whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-medium">{{ $label }}</button>
                        @endforeach
                    </div>

                    <div class="max-h-[55vh] overflow-y-auto p-4">
                        <div x-show="tab==='overview'" class="space-y-4">
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Service Coverage</h3>
                                <div class="mt-1.5 text-sm text-slate-700">{{ $selected->coverage_area ?? '—' }}</div>
                                @if($selected->districts_covered)<div class="text-xs text-slate-400">{{ $selected->districts_covered }} districts covered</div>@endif
                            </div>
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Service Info</h3>
                                <dl class="mt-1.5 space-y-1 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Service Type</dt><dd class="text-slate-700">{{ $selected->service_type?->label() }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Delivery Time</dt><dd class="text-slate-700">{{ $selected->delivery_time ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">COD Support</dt><dd>{{ $selected->cod_support ? '✓ Yes' : '✕ No' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Max COD</dt><dd class="text-slate-700">{{ $selected->max_cod_amount ? $money($selected->max_cod_amount) : '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Weight Limit</dt><dd class="text-slate-700">{{ $selected->weight_limit ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Pickup Time</dt><dd class="text-slate-700">{{ $selected->pickup_time ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Charge</dt><dd class="text-slate-700">{{ $money($selected->default_charge) }}</dd></div>
                                </dl>
                            </div>
                        </div>

                        <div x-show="tab==='services'" x-cloak class="space-y-3">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">API Integration</h3>
                            @if ($selected->integration)
                                <div class="rounded-lg bg-slate-50 p-3 text-sm">
                                    <div class="flex items-center justify-between"><span class="font-medium text-slate-700">{{ \App\Support\IntegrationProviders::label('courier', $selected->integration->platform) }}</span>
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $selected->integration->status === 'connected' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ ucfirst($selected->integration->status) }}</span></div>
                                    <div class="mt-1 text-xs text-slate-400">{{ $selected->integration->base_url }}</div>
                                </div>
                                @can('couriers.manage')
                                    <div class="flex gap-2">
                                        <button wire:click="connectApi({{ $selected->id }})" class="flex-1 rounded-lg border border-slate-200 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage API</button>
                                        <button wire:click="disconnectApi({{ $selected->id }})" wire:confirm="Disconnect API?" class="rounded-lg border border-red-200 px-3 py-2 text-sm font-semibold text-red-600 hover:bg-red-50">Disconnect</button>
                                    </div>
                                @endcan
                            @else
                                <p class="text-sm text-slate-500">No API connected. Connect to auto-dispatch shipments.</p>
                                @can('couriers.manage')<button wire:click="connectApi({{ $selected->id }})" class="w-full rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700">Connect API</button>@endcan
                            @endif
                        </div>

                        <div x-show="tab==='performance'" x-cloak>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Performance</h3>
                            <dl class="mt-2 space-y-1.5 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Total Shipments</dt><dd class="font-medium text-slate-800">{{ $perf['total'] }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Delivered</dt><dd class="text-green-600">{{ $perf['delivered'] }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">In Transit</dt><dd class="text-blue-600">{{ $perf['transit'] }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Returned</dt><dd class="text-rose-600">{{ $perf['returned'] }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Cancelled</dt><dd class="text-red-600">{{ $perf['cancelled'] }}</dd></div>
                            </dl>
                        </div>

                        <div x-show="tab==='cod'" x-cloak>
                            <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">COD Remittance</h3>
                            <dl class="mt-2 space-y-1.5 text-sm">
                                <div class="flex justify-between"><dt class="text-slate-500">Collected</dt><dd class="font-medium text-slate-800">{{ $money($perf['cod_collected']) }}</dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Pending Remittance</dt><dd class="text-amber-600">{{ $money($perf['cod_pending']) }}</dd></div>
                            </dl>
                            <a href="{{ route('courier.cod') }}" wire:navigate class="mt-3 inline-block text-xs font-semibold text-blue-600">Go to COD Remittance →</a>
                        </div>
                    </div>

                    @can('couriers.manage')
                        <div class="grid grid-cols-2 gap-2 border-t border-slate-100 p-3">
                            <button wire:click="edit({{ $selected->id }})" class="rounded-lg border border-slate-200 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit Courier</button>
                            <button wire:click="toggleActive({{ $selected->id }})" class="rounded-lg border py-2 text-sm font-semibold {{ $selected->is_active ? 'border-red-200 text-red-600 hover:bg-red-50' : 'border-green-200 text-green-700 hover:bg-green-50' }}">{{ $selected->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </div>
                    @endcan
                </div>
            </aside>
        @endif
    </div>

    {{-- Add/edit modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Courier</h3>
                <form wire:submit="save" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="block text-sm font-medium text-slate-700">Courier name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Service type</label><select wire:model="service_type" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@foreach ($serviceTypes as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-slate-700">Brand / Provider</label><select wire:model="type" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Manual</option>@foreach ($brandTypes as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select></div>
                    <div><label class="block text-sm font-medium text-slate-700">Phone</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Website</label><input type="text" wire:model="website" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Coverage area</label><input type="text" wire:model="coverage_area" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Districts covered</label><input type="number" wire:model="districts_covered" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Delivery time</label><input type="text" wire:model="delivery_time" placeholder="1-3 Days" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Default charge</label><input type="number" step="0.01" wire:model="default_charge" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Max COD amount</label><input type="number" step="0.01" wire:model="max_cod_amount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Weight limit</label><input type="text" wire:model="weight_limit" placeholder="0-20 kg" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Pickup time</label><input type="text" wire:model="pickup_time" placeholder="10:00 AM - 6:00 PM" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div class="sm:col-span-2"><label class="block text-sm font-medium text-slate-700">Address</label><input type="text" wire:model="address" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="cod_support" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"> COD Support</label>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"> Active</label>
                    <div class="sm:col-span-2 flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif

    {{-- Connect API modal --}}
    @if ($showApiModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Connect Courier API</h3>
                <p class="mt-1 text-sm text-slate-500">Enter the courier portal credentials to auto-dispatch shipments.</p>
                <form wire:submit="saveApi" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Provider</label>
                        <select wire:model.live="apiProvider" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@foreach ($apiProviders as $slug => $def)<option value="{{ $slug }}">{{ $def['label'] }}</option>@endforeach</select>
                    </div>
                    @foreach ($apiFields as $key => $def)
                        <div>
                            <label class="block text-sm font-medium text-slate-700">{{ $def['label'] }} @if($def['required'])<span class="text-red-600">*</span>@endif</label>
                            <input type="{{ $def['type'] === 'password' ? 'password' : 'text' }}" wire:model="apiCreds.{{ $key }}" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            @if(!empty($def['hint']))<p class="mt-1 text-xs text-slate-400">{{ $def['hint'] }}</p>@endif
                            @error("apiCreds.{$key}")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showApiModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save &amp; Test</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
