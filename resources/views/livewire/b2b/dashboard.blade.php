@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $m = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">B2B Workspace</h1><p class="text-sm text-slate-500">Wholesale sales, follow-up &amp; clients — separate from retail</p></div>
        @can('b2b.manage')<a href="{{ route('b2b.orders.create') }}" wire:navigate class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">New B2B Order</a>@endcan
    </div>
    <x-b2b-nav active="dashboard" />

    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Total Sales" :value="$m($kpis['total_sales'])" iconBg="bg-violet-500" :delta="$kpis['total_sales_delta']" deltaLabel="vs last month" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Orders Today" :value="$kpis['orders_today']" iconBg="bg-green-500" :delta="$kpis['orders_today_delta']" deltaLabel="vs yesterday" iconPath="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        <x-stat-card label="Net Profit" :value="$m($kpis['net_profit'])" iconBg="bg-amber-500" deltaLabel="This month (revenue − cost)" iconPath="M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z" />
        <x-stat-card label="Low Stock Items" :value="$kpis['low_stock'].' SKU'" iconBg="bg-red-500" actionLabel="View Details" :actionHref="route('inventory.index')" iconPath="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
        <x-stat-card label="Pending Shipments" :value="$kpis['pending_shipments']" iconBg="bg-blue-500" actionLabel="View Details" :actionHref="route('b2b.orders')" iconPath="M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0" />
        <x-stat-card label="COD Pending" :value="$m($kpis['cod_pending'])" iconBg="bg-fuchsia-500" actionLabel="View Details" :actionHref="route('b2b.orders')" iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-xl bg-white ring-1 ring-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-700">Recent B2B Orders</h2><a href="{{ route('b2b.orders') }}" wire:navigate class="text-xs font-semibold text-indigo-600">View All</a></div>
            <table class="min-w-full divide-y divide-slate-200 text-sm"><tbody class="divide-y divide-slate-100">
                @forelse ($recentOrders as $o)
                    <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-medium text-slate-800">{{ $o->order_number }}</td><td class="px-4 py-3 text-slate-600">{{ $o->b2bClient?->company_name }}</td><td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $o->status->color() }}">{{ $o->status->label() }}</span></td><td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $m($o->total) }}</td></tr>
                @empty<tr><td colspan="4" class="px-4 py-10 text-center text-slate-400">No B2B orders yet.</td></tr>@endforelse
            </tbody></table>
        </div>

        <div class="rounded-xl bg-white ring-1 ring-slate-200">
            <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3"><h2 class="text-sm font-semibold text-slate-700">Top B2B Clients</h2><a href="{{ route('b2b.clients') }}" wire:navigate class="text-xs font-semibold text-indigo-600">View All</a></div>
            <table class="min-w-full divide-y divide-slate-200 text-sm"><tbody class="divide-y divide-slate-100">
                @forelse ($topClients as $c)
                    <tr class="hover:bg-slate-50"><td class="px-4 py-3 font-medium text-slate-800">{{ $c->company_name }}</td><td class="px-4 py-3 text-slate-500">{{ $c->orders_count }} orders</td><td class="px-4 py-3 text-right tabular-nums font-medium text-slate-700">{{ $m($c->purchase ?? 0) }}</td></tr>
                @empty<tr><td colspan="3" class="px-4 py-10 text-center text-slate-400">No clients yet.</td></tr>@endforelse
            </tbody></table>
        </div>
    </div>
</div>
