@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $money = fn ($v) => $tk.number_format((float) $v, 0);
    $typeBadge = ['retail' => 'bg-blue-100 text-blue-700', 'wholesale' => 'bg-purple-100 text-purple-700'];
    $statusBadge = ['active' => 'bg-green-100 text-green-700', 'inactive' => 'bg-rose-100 text-rose-700'];
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Customers</h1><p class="text-sm text-slate-500">Manage and grow your customer relationships</p></div>
        <div class="flex items-center gap-2">
            @can('customers.manage')<button wire:click="$set('showImport', true)" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Import Customers</button>@endcan
            <button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export</button>
            @can('customers.manage')<button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add New Customer</button>@endcan
        </div>
    </div>

    {{-- KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat-card label="Total Customers" :value="number_format($kpis['total'])" iconBg="bg-blue-500" iconPath="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0m8 0a3 3 0 10-2-5.24" />
        <x-stat-card label="New (This Month)" :value="number_format($kpis['new'])" iconBg="bg-green-500" iconPath="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-4a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
        <x-stat-card label="Total Orders" :value="number_format($kpis['orders'])" iconBg="bg-violet-500" iconPath="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        <x-stat-card label="Total Revenue" :value="$money($kpis['revenue'])" iconBg="bg-amber-500" iconPath="M9 7h6m-6 4h6m-6 4h4M5 3h14a1 1 0 011 1v16l-3-2-2 2-2-2-2 2-2-2-3 2V4a1 1 0 011-1z" />
        <x-stat-card label="Repeat Customers" :value="number_format($kpis['repeat'])" iconBg="bg-cyan-500" iconPath="M3 17l6-6 4 4 8-8" :deltaLabel="$kpis['repeat_pct'].'% of total'" />
    </div>

    <div class="flex flex-col gap-5 xl:flex-row">
        <div class="min-w-0 flex-1">
            {{-- Filters --}}
            <div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-white p-3 ring-1 ring-slate-200">
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search name, phone, email…" class="min-w-44 flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <select wire:model.live="type" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Types</option><option value="retail">Retail</option><option value="wholesale">Wholesale</option></select>
                <select wire:model.live="status" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Status</option><option value="active">Active</option><option value="inactive">Inactive</option></select>
                <select wire:model.live="city" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Cities</option>@foreach ($cities as $c)<option value="{{ $c }}">{{ $c }}</option>@endforeach</select>
                <select wire:model.live="source" class="rounded-md border-slate-300 text-sm shadow-sm"><option value="">All Sources</option>@foreach ($sources as $s)<option value="{{ $s }}">{{ $s }}</option>@endforeach</select>
                <button wire:click="resetFilters" class="rounded-md bg-slate-100 px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-200">Reset</button>
            </div>

            {{-- Table --}}
            <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>
                            <th class="px-4 py-3">Customer ID</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">City</th><th class="px-4 py-3 text-right">Orders</th><th class="px-4 py-3 text-right">Spent</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th>
                        </tr></thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($customers as $c)
                                <tr class="hover:bg-slate-50 {{ $selectedId === $c->id ? 'bg-blue-50/50' : '' }}">
                                    <td class="px-4 py-3 font-medium text-slate-500">#{{ $c->code }}</td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2.5">
                                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">{{ strtoupper(\Illuminate\Support\Str::of($c->name)->explode(' ')->map(fn($w)=>$w[0]??'')->take(2)->implode('')) }}</span>
                                            <div><button wire:click="selectCustomer({{ $c->id }})" class="font-medium text-slate-800 hover:text-blue-600">{{ $c->name }}</button><div class="text-xs text-slate-400">{{ $c->email }}</div></div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-slate-600">{{ $c->phone ?? '—' }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $typeBadge[$c->type] ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($c->type) }}</span></td>
                                    <td class="px-4 py-3 text-slate-600">{{ $c->city ?? '—' }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums">{{ $c->orders_count }}</td>
                                    <td class="px-4 py-3 text-right tabular-nums font-medium text-green-600">{{ $money($c->total_spent ?? 0) }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $statusBadge[$c->status] ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($c->status) }}</span></td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-end gap-1 text-slate-400">
                                            <button wire:click="selectCustomer({{ $c->id }})" title="View" class="rounded p-1 hover:bg-slate-100 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/></svg></button>
                                            @can('customers.manage')<button wire:click="edit({{ $c->id }})" title="Edit" class="rounded p-1 hover:bg-slate-100 hover:text-slate-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.4-9.4a2 2 0 112.8 2.8L11.8 15.7 8 17l1.3-3.8 9.3-9.4z"/></svg></button>@endcan
                                        </div>
                                    </td>
                                </tr>
                            @empty<tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No customers found.</td></tr>@endforelse
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-4 py-3">
                    <div class="flex items-center gap-2 text-sm text-slate-500"><span>Show</span><select wire:model.live="perPage" class="rounded-md border-slate-300 py-1 text-sm shadow-sm"><option>10</option><option>25</option><option>50</option></select></div>
                    <div>{{ $customers->links() }}</div>
                </div>
            </div>
        </div>

        {{-- Detail drawer --}}
        @if ($selected)
            <aside class="w-full shrink-0 xl:w-96" x-data="{ tab: 'overview' }">
                <div class="rounded-xl bg-white ring-1 ring-slate-200">
                    <div class="flex items-start justify-between border-b border-slate-100 p-4">
                        <div class="flex items-center gap-3">
                            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-lg font-bold text-blue-700">{{ strtoupper(substr($selected->name, 0, 1)) }}</span>
                            <div>
                                <div class="flex items-center gap-2"><h2 class="text-base font-bold text-slate-900">{{ $selected->name }}</h2><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $statusBadge[$selected->status] ?? '' }}">{{ ucfirst($selected->status) }}</span></div>
                                <div class="text-xs text-slate-400">#{{ $selected->code }}</div>
                                <div class="mt-1 text-xs text-slate-500">{{ $selected->phone }} @if($selected->email)· {{ $selected->email }}@endif</div>
                            </div>
                        </div>
                        <button wire:click="closeDrawer" class="rounded p-1 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
                    </div>

                    <div class="flex gap-0.5 overflow-x-auto border-b border-slate-100 px-2">
                        @foreach (['overview' => 'Overview', 'orders' => 'Orders ('.$summary['total'].')', 'addresses' => 'Addresses ('.$selected->addresses->count().')', 'notes' => 'Notes', 'history' => 'History'] as $key => $label)
                            <button @click="tab='{{ $key }}'" :class="tab==='{{ $key }}' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500'" class="whitespace-nowrap border-b-2 px-2.5 py-2 text-xs font-medium">{{ $label }}</button>
                        @endforeach
                    </div>

                    <div class="max-h-[60vh] overflow-y-auto p-4">
                        {{-- Overview --}}
                        <div x-show="tab==='overview'" class="space-y-4">
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Customer Information</h3>
                                <dl class="mt-1.5 space-y-1 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Type</dt><dd><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $typeBadge[$selected->type] ?? '' }}">{{ ucfirst($selected->type) }}</span></dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Registration Date</dt><dd class="text-slate-700">{{ $selected->created_at->format('M j, Y') }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Source</dt><dd class="text-slate-700">{{ $selected->source ?? '—' }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Last Order</dt><dd class="text-slate-700">{{ $selected->orders->first()?->created_at->format('M j, Y') ?? '—' }}</dd></div>
                                </dl>
                            </div>
                            <div>
                                <h3 class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Order Summary</h3>
                                <dl class="mt-1.5 space-y-1 text-sm">
                                    <div class="flex justify-between"><dt class="text-slate-500">Total Orders</dt><dd class="font-medium text-slate-800">{{ $summary['total'] }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Completed</dt><dd class="text-green-600">{{ $summary['completed'] }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Pending</dt><dd class="text-amber-600">{{ $summary['pending'] }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Cancelled</dt><dd class="text-red-600">{{ $summary['cancelled'] }}</dd></div>
                                    <div class="flex justify-between border-t border-slate-100 pt-1 font-semibold"><dt class="text-slate-700">Total Spent</dt><dd class="text-slate-900">{{ $money($summary['spent']) }}</dd></div>
                                    <div class="flex justify-between"><dt class="text-slate-500">Avg Order Value</dt><dd class="text-slate-700">{{ $money($summary['avg']) }}</dd></div>
                                </dl>
                            </div>
                        </div>

                        {{-- Orders --}}
                        <div x-show="tab==='orders'" x-cloak class="space-y-2">
                            @forelse ($selected->orders as $o)
                                <div class="flex items-center justify-between rounded-lg border border-slate-100 p-2.5 text-sm">
                                    <div><div class="font-medium text-slate-800">{{ $o->order_number }}</div><div class="text-[11px] text-slate-400">{{ $o->created_at->format('d M Y') }}</div></div>
                                    <div class="text-right"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $o->status->color() }}">{{ $o->status->label() }}</span><div class="mt-0.5 text-xs font-semibold text-slate-700">{{ $money($o->total) }}</div></div>
                                </div>
                            @empty<p class="text-sm text-slate-400">No orders yet.</p>@endforelse
                        </div>

                        {{-- Addresses --}}
                        <div x-show="tab==='addresses'" x-cloak class="space-y-2">
                            @forelse ($selected->addresses as $a)
                                <div class="rounded-lg border border-slate-100 p-2.5 text-sm">
                                    <div class="flex items-center justify-between"><span class="font-medium text-slate-700">{{ $a->label }}</span>@can('customers.manage')<button wire:click="deleteAddress({{ $a->id }})" class="text-xs text-red-500 hover:text-red-700">Remove</button>@endcan</div>
                                    <div class="text-slate-600">{{ $a->address }}{{ $a->area ? ', '.$a->area : '' }}{{ $a->city ? ', '.$a->city : '' }}</div>
                                    @if($a->phone)<div class="text-xs text-slate-400">{{ $a->phone }}</div>@endif
                                </div>
                            @empty<p class="text-sm text-slate-400">No addresses saved.</p>@endforelse
                            @can('customers.manage')
                                @if ($showAddress)
                                    <div class="space-y-2 rounded-lg border border-blue-100 bg-blue-50/50 p-3">
                                        <input type="text" wire:model="aLabel" placeholder="Label (Home/Office)" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                        <input type="text" wire:model="aAddress" placeholder="Address *" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('aAddress')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                                        <div class="grid grid-cols-2 gap-2"><input type="text" wire:model="aArea" placeholder="Area" class="rounded-md border-slate-300 text-sm shadow-sm"><input type="text" wire:model="aCity" placeholder="City" class="rounded-md border-slate-300 text-sm shadow-sm"></div>
                                        <input type="text" wire:model="aPhone" placeholder="Phone" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                        <div class="flex justify-end gap-2"><button wire:click="$set('showAddress', false)" class="text-xs text-slate-500">Cancel</button><button wire:click="addAddress" class="rounded-md bg-blue-600 px-3 py-1 text-xs font-semibold text-white">Save</button></div>
                                    </div>
                                @else
                                    <button wire:click="$set('showAddress', true)" class="w-full rounded-lg border border-dashed border-slate-300 py-2 text-xs font-medium text-slate-500 hover:bg-slate-50">+ Add address</button>
                                @endif
                            @endcan
                        </div>

                        {{-- Notes --}}
                        <div x-show="tab==='notes'" x-cloak class="space-y-3">
                            @can('customers.manage')
                                <div class="flex gap-2">
                                    <input type="text" wire:model="noteBody" wire:keydown.enter="addNote" placeholder="Add a note…" class="flex-1 rounded-md border-slate-300 text-sm shadow-sm">
                                    <button wire:click="addNote" class="rounded-md bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white">Add</button>
                                </div>
                                @error('noteBody')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                            @endcan
                            @forelse ($selected->customerNotes as $n)
                                <div class="rounded-lg border border-slate-100 p-2.5 text-sm"><div class="text-slate-700">{{ $n->body }}</div><div class="mt-0.5 text-[11px] text-slate-400">{{ $n->user?->name ? $n->user->name.' · ' : '' }}{{ $n->created_at->diffForHumans() }}</div></div>
                            @empty<p class="text-sm text-slate-400">No notes yet.</p>@endforelse
                        </div>

                        {{-- History --}}
                        <div x-show="tab==='history'" x-cloak class="space-y-3">
                            <div class="flex gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-slate-300"></span><div class="text-sm"><div class="text-slate-700">Customer registered</div><div class="text-[11px] text-slate-400">{{ $selected->created_at->format('d M Y, h:i A') }}</div></div></div>
                            @foreach ($selected->orders as $o)
                                <div class="flex gap-2.5"><span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-blue-500"></span><div class="text-sm"><div class="text-slate-700">Order {{ $o->order_number }} · {{ $o->status->label() }}</div><div class="text-[11px] text-slate-400">{{ $o->created_at->format('d M Y, h:i A') }} · {{ $money($o->total) }}</div></div></div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Actions --}}
                    <div class="space-y-2 border-t border-slate-100 p-3">
                        <div class="grid grid-cols-2 gap-2">
                            @can('orders.create')<a href="{{ route('orders.create') }}" wire:navigate class="rounded-lg bg-blue-600 py-2 text-center text-sm font-semibold text-white hover:bg-blue-700">New Order</a>@endcan
                            @if ($selected->phone)<a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $selected->phone) }}" target="_blank" class="rounded-lg border border-green-600 py-2 text-center text-sm font-semibold text-green-700 hover:bg-green-50">Send Message</a>@endif
                        </div>
                        @can('customers.manage')<button wire:click="edit({{ $selected->id }})" class="w-full rounded-lg border border-slate-200 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit Customer</button>@endcan
                    </div>
                </div>
            </aside>
        @endif
    </div>

    {{-- Add/edit modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Customer</h3>
                <form wire:submit="save" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="block text-sm font-medium text-slate-700">Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Phone</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Type</label><select wire:model="ctype" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="retail">Retail</option><option value="wholesale">Wholesale</option></select></div>
                    <div><label class="block text-sm font-medium text-slate-700">Status</label><select wire:model="cstatus" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                    <div><label class="block text-sm font-medium text-slate-700">City</label><input type="text" wire:model="cityField" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Source</label><input type="text" wire:model="source_field" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div class="sm:col-span-2"><label class="block text-sm font-medium text-slate-700">Address</label><input type="text" wire:model="address" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div class="sm:col-span-2 flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif

    {{-- Import modal --}}
    @if ($showImport)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Import Customers</h3>
                <p class="mt-1 text-sm text-slate-500">CSV columns: <code class="text-xs">name, phone, email, city, type, source</code></p>
                <form wire:submit="import" class="mt-4 space-y-4">
                    <input type="file" wire:model="importFile" accept=".csv,text/csv" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    @error('importFile')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showImport', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Import</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
