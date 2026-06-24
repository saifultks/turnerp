@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $money = fn ($v) => $tk.number_format((float) $v, 0);
    $deltaHtml = function ($d) {
        if ($d === null) return '';
        $up = $d >= 0;
        return '<span class="'.($up ? 'text-green-600' : 'text-red-600').'">'.($up ? '↑' : '↓').' '.abs($d).'%</span> <span class="text-slate-400">vs prev</span>';
    };
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Reports</h1><p class="text-sm text-slate-500">Analyze your business performance and make data-driven decisions</p></div>
        <div class="flex flex-wrap items-center gap-2">
            <input type="date" wire:model.live="dateFrom" class="rounded-md border-slate-300 text-sm shadow-sm">
            <span class="text-slate-400">–</span>
            <input type="date" wire:model.live="dateTo" class="rounded-md border-slate-300 text-sm shadow-sm">
            <button wire:click="$set('showSchedule', true)" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Schedule Report</button>
            <a href="{{ route('reports.custom') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Create Custom Report</a>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
        <x-stat-card label="Total Sales" :value="$money($kpis['sales'])" iconBg="bg-blue-500" :delta="$kpis['sales_delta']" deltaLabel="vs prev" iconPath="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
        <x-stat-card label="Total Orders" :value="number_format($kpis['orders'])" iconBg="bg-green-500" :delta="$kpis['orders_delta']" deltaLabel="vs prev" iconPath="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.3 4.6A1 1 0 005.6 19H17m0 0a2 2 0 100 4 2 2 0 000-4zm-9 2a2 2 0 11-4 0 2 2 0 014 0z" />
        <x-stat-card label="Total Revenue" :value="$money($kpis['revenue'])" iconBg="bg-amber-500" :delta="$kpis['revenue_delta']" deltaLabel="vs prev" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="New Customers" :value="number_format($kpis['customers'])" iconBg="bg-violet-500" :delta="$kpis['customers_delta']" deltaLabel="vs prev" iconPath="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0" />
        <x-stat-card label="Return Requests" :value="number_format($kpis['returns'])" iconBg="bg-red-500" :delta="$kpis['returns_delta']" deltaLabel="vs prev" iconPath="M4 4v5h5M4 9a8 8 0 1116 0" />
    </div>

    <x-reports-nav active="overview" />

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        <div class="space-y-5 xl:col-span-2">
            {{-- Sales Overview line --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Sales Overview</h2>
                    <div class="flex items-center gap-3 text-xs"><span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-blue-500"></span>This Week</span><span class="flex items-center gap-1.5 text-slate-400"><span class="h-2 w-2 rounded-full bg-slate-300"></span>Last Week</span></div>
                </div>
                <svg viewBox="0 0 {{ $charts['w'] }} {{ $charts['h'] }}" class="mt-3 w-full" style="height:200px" preserveAspectRatio="none">
                    @foreach ([0,0.25,0.5,0.75,1] as $g)<line x1="0" y1="{{ 20 + $g*180 }}" x2="{{ $charts['w'] }}" y2="{{ 20 + $g*180 }}" stroke="#f1f5f9"/>@endforeach
                    <polyline points="{{ $charts['lastWeek'] }}" fill="none" stroke="#cbd5e1" stroke-width="2"/>
                    <polyline points="{{ $charts['thisWeek'] }}" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                </svg>
                <div class="mt-1 flex justify-between text-[11px] text-slate-400">@foreach ($charts['weekLabels'] as $l)<span>{{ $l }}</span>@endforeach</div>
            </div>

            {{-- Revenue by day bars --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Revenue by Day</h2>
                <div class="mt-4 flex items-end justify-between gap-2" style="height:160px">
                    @foreach ($charts['bars'] as $b)
                        <div class="group flex flex-1 flex-col items-center justify-end gap-1" style="height:100%">
                            <div class="hidden rounded bg-slate-800 px-2 py-1 text-[10px] text-white group-hover:block">{{ $money($b['value']) }}</div>
                            <div class="w-full rounded-t bg-blue-500" style="height: {{ max($b['h'], 2) }}%"></div>
                            <span class="text-[10px] text-slate-400">{{ $b['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Top cities --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Top Cities by Sales</h2></div>
                <table class="mt-3 min-w-full text-sm"><thead class="text-left text-[11px] uppercase text-slate-400"><tr><th class="py-1">City</th><th class="py-1 text-right">Orders</th><th class="py-1 text-right">Revenue</th></tr></thead>
                    <tbody>
                        @forelse ($cities as $c)<tr class="border-t border-slate-100"><td class="py-2 text-slate-700">{{ $c['city'] }}</td><td class="py-2 text-right tabular-nums">{{ $c['orders'] }}</td><td class="py-2 text-right tabular-nums text-slate-700">{{ $money($c['revenue']) }}</td></tr>
                        @empty<tr><td colspan="3" class="py-4 text-center text-slate-400">No data in range.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-5">
            {{-- Orders by status donut --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Orders by Status</h2>
                <div class="mt-3 flex items-center gap-4">
                    <svg viewBox="0 0 120 120" class="h-32 w-32 shrink-0">
                        <g transform="rotate(-90 60 60)">
                            <circle cx="60" cy="60" r="54" fill="none" stroke="#f1f5f9" stroke-width="12"/>
                            @foreach ($ordersDonut['slices'] as $s)<circle cx="60" cy="60" r="54" fill="none" stroke="{{ $s['color'] }}" stroke-width="12" stroke-dasharray="{{ $s['dash'] }} {{ $s['gap'] }}" stroke-dashoffset="{{ $s['offset'] }}"/>@endforeach
                        </g>
                        <text x="60" y="58" text-anchor="middle" class="fill-slate-800 text-[14px] font-bold">{{ number_format($ordersDonut['total']) }}</text>
                        <text x="60" y="72" text-anchor="middle" class="fill-slate-400 text-[8px]">Total</text>
                    </svg>
                    <div class="flex-1 space-y-1 text-xs">
                        @foreach ($ordersDonut['slices'] as $s)<div class="flex items-center justify-between"><span class="flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full" style="background:{{ $s['color'] }}"></span>{{ $s['label'] }}</span><span class="tabular-nums text-slate-500">{{ number_format($s['value']) }} ({{ $s['pct'] }}%)</span></div>@endforeach
                    </div>
                </div>
            </div>

            {{-- Sales by channel donut --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Sales by Channel</h2>
                <div class="mt-3 flex items-center gap-4">
                    <svg viewBox="0 0 120 120" class="h-32 w-32 shrink-0">
                        <g transform="rotate(-90 60 60)">
                            <circle cx="60" cy="60" r="54" fill="none" stroke="#f1f5f9" stroke-width="12"/>
                            @foreach ($channelDonut['slices'] as $s)<circle cx="60" cy="60" r="54" fill="none" stroke="{{ $s['color'] }}" stroke-width="12" stroke-dasharray="{{ $s['dash'] }} {{ $s['gap'] }}" stroke-dashoffset="{{ $s['offset'] }}"/>@endforeach
                        </g>
                        <text x="60" y="58" text-anchor="middle" class="fill-slate-800 text-[11px] font-bold">{{ $money($channelDonut['total']) }}</text>
                        <text x="60" y="72" text-anchor="middle" class="fill-slate-400 text-[8px]">Total</text>
                    </svg>
                    <div class="flex-1 space-y-1 text-xs">
                        @foreach ($channelDonut['slices'] as $s)<div class="flex items-center justify-between"><span class="flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full" style="background:{{ $s['color'] }}"></span>{{ $s['label'] }}</span><span class="tabular-nums text-slate-500">{{ $s['pct'] }}%</span></div>@endforeach
                    </div>
                </div>
            </div>

            {{-- Top products --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Top Selling Products</h2><a href="{{ route('reports.sales') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
                <div class="mt-3 space-y-2">
                    @forelse ($products as $i => $p)<div class="flex items-center gap-2 text-sm"><span class="flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-500">{{ $i+1 }}</span><span class="flex-1 truncate text-slate-700">{{ $p['product_name'] }}</span><span class="text-right"><span class="block tabular-nums text-slate-700">{{ number_format($p['qty']) }} pcs</span></span></div>
                    @empty<p class="py-3 text-center text-xs text-slate-400">No sales in range.</p>@endforelse
                </div>
            </div>

            {{-- Recent reports --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Recent Reports</h2>
                <div class="mt-3 space-y-2">
                    @forelse ($recent as $r)<div class="flex items-center justify-between text-sm"><div><div class="text-slate-700">{{ $r->name }}</div><div class="text-[11px] text-slate-400">{{ $r->created_at->format('M j, Y h:i A') }}</div></div><span class="rounded px-1.5 py-0.5 text-[10px] font-medium {{ $r->format === 'excel' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ strtoupper($r->format) }}</span></div>
                    @empty<p class="py-3 text-center text-xs text-slate-400">No reports generated yet.</p>@endforelse
                </div>
            </div>
        </div>
    </div>

    {{-- Quick actions --}}
    <div class="mt-5 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="text-base font-semibold text-slate-800">Quick Report Actions</h2>
        <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @php $qa = [['Sales','reports.sales','View detailed sales','bg-blue-500'],['Inventory','reports.inventory','Stock analytics','bg-amber-500'],['Customers','reports.customers','Customer behaviour','bg-violet-500'],['Financial','reports.profit-loss','Financial summary','bg-green-500'],['Courier','reports.courier','Delivery performance','bg-cyan-500'],['Returns','reports.returns','Returns analytics','bg-rose-500']]; @endphp
            @foreach ($qa as [$label,$route,$desc,$color])
                @if (Route::has($route))
                    <a href="{{ route($route) }}" wire:navigate class="rounded-xl border border-slate-200 p-3 text-center transition hover:border-blue-300 hover:bg-blue-50">
                        <span class="mx-auto flex h-9 w-9 items-center justify-center rounded-full {{ $color }} text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z"/></svg></span>
                        <div class="mt-1.5 text-sm font-medium text-slate-700">{{ $label }}</div><div class="text-[10px] text-slate-400">{{ $desc }}</div>
                    </a>
                @endif
            @endforeach
        </div>
    </div>

    {{-- Schedule modal --}}
    @if ($showSchedule)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Schedule Report</h3>
                <form wire:submit="scheduleReport" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Report</label><select wire:model="schType" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="sales">Sales</option><option value="inventory">Inventory</option><option value="customers">Customers</option><option value="financial">Financial</option><option value="courier">Courier</option><option value="returns">Returns</option></select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Frequency</label><select wire:model="schFrequency" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Format</label><select wire:model="schFormat" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="pdf">PDF</option><option value="excel">Excel</option><option value="csv">CSV</option></select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Email to</label><input type="email" wire:model="schEmail" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('schEmail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showSchedule', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Schedule</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
