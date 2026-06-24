@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $money = fn ($v, $dec = 0) => $tk.number_format((float) $v, $dec);
    $hour = (int) now()->format('G');
    $greeting = $hour < 12 ? 'Good Morning' : ($hour < 17 ? 'Good Afternoon' : 'Good Evening');
@endphp

<div class="space-y-6">
    {{-- Greeting --}}
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">{{ $greeting }}, {{ \Illuminate\Support\Str::of(auth()->user()->name)->explode(' ')->first() }}! 👋</h1>
            <p class="text-sm text-slate-500">Here's what's happening with your business today.</p>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600">
            This Month: {{ now()->startOfMonth()->format('M j') }} – {{ now()->format('M j, Y') }}
        </div>
    </div>

    {{-- KPI cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-6">
        <x-stat-card label="Total Sales" :value="$money($kpis['total_sales'])" iconBg="bg-violet-500"
            iconPath="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
            :delta="$kpis['total_sales_delta']" deltaLabel="vs last month" />

        <x-stat-card label="Orders Today" :value="$kpis['orders_today']" iconBg="bg-green-500"
            iconPath="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6A1 1 0 005.6 19H17m0 0a2 2 0 100 4 2 2 0 000-4zm-9 2a2 2 0 11-4 0 2 2 0 014 0z"
            :delta="$kpis['orders_today_delta']" deltaLabel="vs yesterday" />

        <x-stat-card label="Net Profit" :value="$money($kpis['net_profit'])" iconBg="bg-amber-500"
            iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
            deltaLabel="This month (revenue − cost)" />

        <x-stat-card label="Low Stock Items" :value="$kpis['low_stock'].' SKU'" iconBg="bg-red-500"
            iconPath="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
            actionLabel="View Details" :actionHref="route('inventory.index', ['lowStockOnly' => 1])" />

        <x-stat-card label="Pending Shipments" :value="$kpis['pending_shipments']" iconBg="bg-blue-500"
            iconPath="M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0"
            actionLabel="View Details" :actionHref="route('orders.index', ['status' => 'shipped'])" />

        <x-stat-card label="COD Pending" :value="$money($kpis['cod_pending'])" iconBg="bg-fuchsia-500"
            iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
            actionLabel="View Details" :actionHref="route('orders.index', ['status' => 'shipped'])" />
    </div>

    {{-- Middle row: status / chart / follow-up --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
        {{-- Order Status Overview --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70 lg:col-span-4">
            <h2 class="text-base font-semibold text-slate-800">Order Status Overview</h2>
            <div class="mt-4 space-y-2.5">
                @foreach ($statusRows as $row)
                    <div class="flex items-center gap-3 text-sm">
                        <span class="w-28 shrink-0 truncate text-slate-600">{{ $row['label'] }}</span>
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $row['color'] }}" style="width: {{ max($row['pct'], $row['count'] > 0 ? 3 : 0) }}%"></div>
                        </div>
                        <span class="w-14 shrink-0 text-right font-medium tabular-nums text-slate-700">{{ $row['count'] }} <span class="text-xs text-slate-400">({{ $row['pct'] }}%)</span></span>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-sm font-semibold text-slate-700">
                <span>Total Orders</span><span class="tabular-nums">{{ $totalOrders }}</span>
            </div>
        </div>

        {{-- Sales Overview --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70 lg:col-span-5">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-800">Sales Overview</h2>
                <span class="rounded-lg border border-slate-200 px-3 py-1 text-xs font-medium text-slate-500">Last 30 Days</span>
            </div>
            <div class="mt-3 flex items-center gap-4 text-xs">
                <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Revenue ({{ $tk }})</span>
                <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-green-500"></span>Orders</span>
            </div>
            <div class="mt-2">
                <svg viewBox="0 0 {{ $chart['w'] }} {{ $chart['h'] }}" class="w-full" preserveAspectRatio="none" style="height: 240px">
                    <defs>
                        <linearGradient id="revFill" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.25"/>
                            <stop offset="100%" stop-color="#3b82f6" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    @foreach ([0, 0.25, 0.5, 0.75, 1] as $g)
                        <line x1="0" y1="{{ 10 + $g * 206 }}" x2="{{ $chart['w'] }}" y2="{{ 10 + $g * 206 }}" stroke="#f1f5f9" stroke-width="1"/>
                    @endforeach
                    <path d="{{ $chart['revArea'] }}" fill="url(#revFill)" />
                    <path d="{{ $chart['revLine'] }}" fill="none" stroke="#3b82f6" stroke-width="2" stroke-linejoin="round"/>
                    <path d="{{ $chart['ordLine'] }}" fill="none" stroke="#22c55e" stroke-width="2" stroke-linejoin="round"/>
                </svg>
                <div class="mt-1 flex justify-between text-[11px] text-slate-400">
                    <span>{{ $chart['firstLabel'] }}</span><span>{{ $chart['midLabel'] }}</span><span>{{ $chart['lastLabel'] }}</span>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-3 border-t border-slate-100 pt-3 text-sm">
                <div><div class="text-xs text-slate-400">30-day Revenue</div><div class="font-semibold text-slate-800">{{ $money($chart['totalRevenue']) }}</div></div>
                <div><div class="text-xs text-slate-400">30-day Orders</div><div class="font-semibold text-slate-800">{{ $chart['totalOrders'] }}</div></div>
            </div>
        </div>

        {{-- Follow-up Center Summary --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70 lg:col-span-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold text-slate-800">Follow-up Summary</h2>
                <a href="{{ route('follow-ups.index') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3">
                @php
                    $fu = [
                        ['Pending Calls (Today)', $followup['pending_calls'], 'text-green-600'],
                        ['No Response', $followup['no_response'], 'text-red-600'],
                        ['Follow Up 01', $followup['follow_up_01'], 'text-indigo-600'],
                        ['Follow Up 02', $followup['follow_up_02'], 'text-indigo-600'],
                        ['Follow Up 03', $followup['follow_up_03'], 'text-indigo-600'],
                        ['Hold Orders', $followup['hold'], 'text-orange-600'],
                        ["Today's Follow-ups", $followup['today'], 'text-blue-600'],
                        ['Overdue Follow-ups', $followup['overdue'], 'text-rose-600'],
                    ];
                @endphp
                @foreach ($fu as [$label, $value, $color])
                    <div class="rounded-xl bg-slate-50 p-3">
                        <div class="text-[11px] leading-tight text-slate-500">{{ $label }}</div>
                        <div class="mt-1 text-xl font-bold tabular-nums {{ $color }}">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
            <a href="{{ route('follow-ups.index') }}" wire:navigate class="mt-4 block rounded-lg bg-blue-50 py-2 text-center text-sm font-semibold text-blue-700 hover:bg-blue-100">Go to Follow-up Center</a>
        </div>
    </div>

    {{-- Lower row: insights widgets --}}
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-5">
        {{-- Customer Insights --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-slate-800">Customer Insights</h2><span class="text-xs text-slate-400">This Month</span></div>
            <div class="mt-3 space-y-3">
                @foreach ($customers as $row)
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600">{{ $row['label'] }}</span>
                        <span class="text-lg font-bold tabular-nums text-slate-800">{{ $row['value'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="mt-3 border-t border-slate-100 pt-2 text-xs text-slate-400">Full B2B segmentation in Phase 2</div>
        </div>

        {{-- Reorder Opportunities --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-slate-800">Reorder Opportunities</h2><a href="{{ route('b2b.index') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
            <div class="mt-3 space-y-3">
                @forelse ($b2bReorder as $c)
                    <div class="flex items-center justify-between">
                        <span class="truncate text-sm text-slate-700">{{ $c['name'] }}</span>
                        <span class="shrink-0 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">{{ $c['days'] }}d ago</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">No reorder opportunities — clients are active.</p>
                @endforelse
            </div>
        </div>

        {{-- Top Selling Products --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-slate-800">Top Selling Products</h2><span class="text-xs text-slate-400">By units</span></div>
            <div class="mt-3 space-y-3">
                @forelse ($topProducts as $i => $p)
                    <div class="flex items-center gap-3">
                        <span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">{{ $i + 1 }}</span>
                        <span class="flex-1 truncate text-sm text-slate-700">{{ $p['name'] }}</span>
                        <span class="text-sm font-semibold tabular-nums text-slate-800">{{ number_format($p['pcs']) }} <span class="text-xs font-normal text-slate-400">pcs</span></span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">No sales yet.</p>
                @endforelse
            </div>
        </div>

        {{-- Inventory Alerts --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-slate-800">Inventory Alerts</h2><a href="{{ route('inventory.index', ['lowStockOnly' => 1]) }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
            <div class="mt-3 space-y-3">
                @forelse ($inventoryAlerts as $a)
                    <div class="flex items-center justify-between">
                        <div class="min-w-0">
                            <div class="truncate text-sm text-slate-700">{{ $a['name'] }}</div>
                            <div class="text-[11px] text-slate-400">{{ $a['sku'] ?? '—' }}</div>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-[11px] font-medium {{ $a['out'] ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700' }}">Stock: {{ $a['stock'] }}</span>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">All products are well stocked.</p>
                @endforelse
            </div>
        </div>

        {{-- Courier Overview --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
            <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-slate-800">Courier Overview</h2><span class="text-xs text-slate-400">Delivered</span></div>
            <div class="mt-3 space-y-3">
                @forelse ($courier as $c)
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-500">{{ strtoupper(substr($c['name'], 0, 2)) }}</span>
                            <div class="leading-tight">
                                <div class="text-sm font-medium text-slate-700">{{ $c['name'] }}</div>
                                <div class="text-[11px] text-slate-400">{{ $c['shipments'] }} shipments</div>
                            </div>
                        </div>
                        <div class="text-right text-xs text-slate-500">Collected<br><span class="font-semibold text-slate-700">{{ $money($c['collected']) }}</span></div>
                    </div>
                @empty
                    <p class="py-6 text-center text-xs text-slate-400">No courier shipments yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Recent Activities --}}
    <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
        <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Recent Activities</h2><a href="{{ route('orders.index') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            @forelse ($activities as $a)
                <div class="flex items-start gap-2">
                    <span class="mt-0.5 inline-flex shrink-0 rounded-full px-2 py-0.5 text-[10px] font-medium {{ $a['color'] }}">{{ $a['status'] }}</span>
                    <div class="min-w-0 leading-tight">
                        <div class="truncate text-sm font-medium text-slate-700">{{ $a['order'] }}</div>
                        <div class="text-[11px] text-slate-400">{{ $a['who'] ? $a['who'].' · ' : '' }}{{ $a['when'] }}</div>
                    </div>
                </div>
            @empty
                <p class="text-xs text-slate-400">No recent activity.</p>
            @endforelse
        </div>
    </div>
</div>
