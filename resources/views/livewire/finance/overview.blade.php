@php
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
    $money = fn ($v) => $tk.number_format((float) $v, 0);
    $compact = function ($v) {
        $v = (float) $v;
        if (abs($v) >= 1.0e+7) return round($v / 1.0e+7, 1).'Cr';
        if (abs($v) >= 1.0e+5) return round($v / 1.0e+5, 1).'L';
        if (abs($v) >= 1000) return round($v / 1000, 1).'K';
        return (string) round($v);
    };
    $pm = fn ($v) => $v ? (\App\Enums\PaymentMethod::tryFrom($v)?->label() ?? ucfirst($v)) : '—';
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Finance Overview</h1>
            <p class="text-sm text-slate-500">Monitor your financial health and manage transactions</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5">
                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M3 11h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                <input type="date" wire:model.live="dateFrom" class="border-0 bg-transparent p-0 text-sm focus:ring-0">
                <span class="text-slate-300">–</span>
                <input type="date" wire:model.live="dateTo" class="border-0 bg-transparent p-0 text-sm focus:ring-0">
            </div>
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    New Transaction
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 z-30 mt-2 w-44 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                    <button wire:click="openModal('income')" @click="open=false" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-600 hover:bg-slate-50"><span class="h-2 w-2 rounded-full bg-green-500"></span>Add Income</button>
                    <button wire:click="openModal('expense')" @click="open=false" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-600 hover:bg-slate-50"><span class="h-2 w-2 rounded-full bg-red-500"></span>Add Expense</button>
                    <button wire:click="openModal('transfer')" @click="open=false" class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-slate-600 hover:bg-slate-50"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Transfer</button>
                </div>
            </div>
        </div>
    </div>

    {{-- KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Total Balance" :value="$money($kpis['balance'])" iconBg="bg-green-500" :delta="$kpis['balance_delta']" deltaLabel="vs last period" iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
        <x-stat-card label="Total Income" :value="$money($kpis['income'])" iconBg="bg-blue-500" :delta="$kpis['income_delta']" deltaLabel="vs last period" iconPath="M12 4v16m0-16l-4 4m4-4l4 4" />
        <x-stat-card label="Total Expense" :value="$money($kpis['expense'])" iconBg="bg-red-500" :delta="$kpis['expense_delta']" deltaLabel="vs last period" iconPath="M12 20V4m0 16l-4-4m4 4l4-4" />
        <x-stat-card label="Net Profit" :value="$money($kpis['net'])" iconBg="bg-violet-500" :delta="$kpis['net_delta']" deltaLabel="vs last period" iconPath="M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z" />
        <x-stat-card label="Outstanding (Receivables)" :value="$money($kpis['receivable'])" iconBg="bg-amber-500" actionLabel="View Details →" :actionHref="route('finance.receivables')" iconPath="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m3-4a3 3 0 116 0v6a2 2 0 002 2h2a2 2 0 002-2v-6a3 3 0 00-3-3h-8z" />
        <x-stat-card label="Payables" :value="$money($kpis['payable'])" iconBg="bg-cyan-500" actionLabel="View Details →" :actionHref="route('finance.payables')" iconPath="M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
    </div>

    <x-finance-nav active="overview" />

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        {{-- Left 2/3 --}}
        <div class="space-y-5 xl:col-span-2">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                {{-- Income vs Expense --}}
                <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-800">Income vs Expense</h2>
                        <select wire:model.live="ieGrouping" class="rounded-lg border-slate-200 py-1 text-xs"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select>
                    </div>
                    <div class="mt-2 flex items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-green-500"></span>Income</span>
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-red-500"></span>Expense</span>
                    </div>
                    <svg viewBox="0 0 {{ $ieChart['w'] }} {{ $ieChart['h'] }}" class="mt-2 w-full" style="height:210px" preserveAspectRatio="none">
                        @foreach ([0,0.25,0.5,0.75,1] as $g)<line x1="0" y1="{{ 24 + $g*($ieChart['h']-48) }}" x2="{{ $ieChart['w'] }}" y2="{{ 24 + $g*($ieChart['h']-48) }}" stroke="#f1f5f9"/>@endforeach
                        @if ($ieChart['area'])<path d="{{ $ieChart['area'] }}" fill="#22c55e" fill-opacity="0.08"/>@endif
                        <polyline points="{{ $ieChart['expensePts'] }}" fill="none" stroke="#ef4444" stroke-width="2.5"/>
                        <polyline points="{{ $ieChart['incomePts'] }}" fill="none" stroke="#22c55e" stroke-width="2.5"/>
                    </svg>
                    <div class="mt-1 flex justify-between text-[10px] text-slate-400">@foreach ($ieChart['labels'] as $l)<span>{{ $l }}</span>@endforeach</div>
                </div>

                {{-- Cash Flow --}}
                <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-800">Cash Flow</h2>
                        <select wire:model.live="cfGrouping" class="rounded-lg border-slate-200 py-1 text-xs"><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select>
                    </div>
                    <div class="mt-2 flex items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-green-500"></span>Inflow</span>
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-red-500"></span>Outflow</span>
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Net Flow</span>
                    </div>
                    <svg viewBox="0 0 {{ $cfChart['w'] }} {{ $cfChart['h'] }}" class="mt-2 w-full" style="height:210px" preserveAspectRatio="none">
                        <line x1="0" y1="{{ $cfChart['base'] }}" x2="{{ $cfChart['w'] }}" y2="{{ $cfChart['base'] }}" stroke="#e2e8f0" stroke-width="1.5"/>
                        @foreach ($cfChart['bars'] as $b)
                            <rect x="{{ $b['inX'] }}" y="{{ $cfChart['base'] - $b['inH'] }}" width="{{ $b['bw'] }}" height="{{ max($b['inH'], 0.1) }}" rx="1.5" fill="#22c55e"/>
                            <rect x="{{ $b['outX'] }}" y="{{ $cfChart['base'] - $b['outH'] }}" width="{{ $b['bw'] }}" height="{{ max($b['outH'], 0.1) }}" rx="1.5" fill="#ef4444"/>
                        @endforeach
                        <polyline points="{{ $cfChart['netPts'] }}" fill="none" stroke="#3b82f6" stroke-width="2"/>
                    </svg>
                    <div class="mt-1 flex justify-between text-[10px] text-slate-400">@foreach ($cfChart['labels'] as $l)<span>{{ $l }}</span>@endforeach</div>
                </div>
            </div>

            {{-- Recent Transactions --}}
            <div class="rounded-2xl bg-white ring-1 ring-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-800">Recent Transactions</h2>
                    <a href="{{ route('finance.transactions') }}" wire:navigate class="text-xs font-semibold text-blue-600 hover:text-blue-700">View All Transactions</a>
                </div>
                <div class="flex gap-1 border-b border-slate-100 px-4">
                    @foreach (['all' => 'All', 'income' => 'Income', 'expense' => 'Expense', 'transfer' => 'Transfer'] as $key => $label)
                        <button wire:click="$set('txnTab', '{{ $key }}')" class="border-b-2 px-3 py-2.5 text-sm font-medium {{ $txnTab === $key ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                            <tr><th class="px-4 py-2.5">Date</th><th class="px-4 py-2.5">Transaction ID</th><th class="px-4 py-2.5">Description</th><th class="px-4 py-2.5">Account</th><th class="px-4 py-2.5">Type</th><th class="px-4 py-2.5">Category</th><th class="px-4 py-2.5 text-right">Amount</th><th class="px-4 py-2.5">Payment Method</th><th class="px-4 py-2.5">Status</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($transactions as $t)
                                <tr class="hover:bg-slate-50">
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $t->transaction_date->format('M j, Y') }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 font-medium text-slate-700">{{ $t->txn_no ?? '—' }}</td>
                                    <td class="px-4 py-2.5 text-slate-700">{{ $t->description ?? $t->payee ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $t->account ?? '—' }}</td>
                                    <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $t->type->color() }}">{{ $t->type->label() }}</span></td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $t->category ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right font-semibold tabular-nums {{ $t->type->value === 'expense' ? 'text-red-600' : ($t->type->value === 'income' ? 'text-green-600' : 'text-slate-700') }}">{{ $t->type->value === 'expense' ? '-' : ($t->type->value === 'income' ? '+' : '') }}{{ $money($t->amount) }}</td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $pm($t->payment_method) }}</td>
                                    <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $t->status === 'completed' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ ucfirst($t->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No transactions yet. Click "New Transaction" to add one.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-4 py-3">{{ $transactions->links() }}</div>
            </div>
        </div>

        {{-- Right 1/3 --}}
        <div class="space-y-5">
            {{-- Account Summary --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Account Summary</h2><a href="{{ route('finance.bank-accounts') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
                <div class="mt-3 text-sm text-slate-400">Total Balance</div>
                <div class="text-2xl font-bold tabular-nums text-slate-900">{{ $money($summary['total']) }}</div>
                <div class="mt-4 space-y-2 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">Bank Balance</span><span class="font-medium tabular-nums text-slate-700">{{ $money($summary['bank']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Cash in Hand</span><span class="font-medium tabular-nums text-slate-700">{{ $money($summary['cash']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Accounts Receivable</span><span class="font-medium tabular-nums text-slate-700">{{ $money($summary['receivable']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Accounts Payable</span><span class="font-medium tabular-nums text-slate-700">{{ $money($summary['payable']) }}</span></div>
                </div>
                <div class="mt-4 flex items-center gap-4 border-t border-slate-100 pt-4">
                    <svg viewBox="0 0 120 120" class="h-28 w-28 shrink-0">
                        <g transform="rotate(-90 60 60)">
                            <circle cx="60" cy="60" r="54" fill="none" stroke="#f1f5f9" stroke-width="12"/>
                            @foreach ($summary['donut']['slices'] as $s)<circle cx="60" cy="60" r="54" fill="none" stroke="{{ $s['color'] }}" stroke-width="12" stroke-dasharray="{{ $s['dash'] }} {{ $s['gap'] }}" stroke-dashoffset="{{ $s['offset'] }}"/>@endforeach
                        </g>
                        <text x="60" y="57" text-anchor="middle" class="fill-slate-800 text-[12px] font-bold">{{ $compact($summary['total']) }}</text>
                        <text x="60" y="70" text-anchor="middle" class="fill-slate-400 text-[7px]">Total Balance</text>
                    </svg>
                    <div class="flex-1 space-y-1.5 text-xs">
                        @foreach ($summary['donut']['slices'] as $s)
                            <div class="flex items-center justify-between"><span class="flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full" style="background:{{ $s['color'] }}"></span>{{ $s['label'] }}</span><span class="tabular-nums {{ $s['pct'] < 0 ? 'text-red-500' : 'text-slate-500' }}">{{ $s['pct'] }}%</span></div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Aging of Receivables --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Aging of Receivables</h2><a href="{{ route('finance.receivables') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
                <div class="mt-3 space-y-3">
                    @foreach ($aging['rows'] as $r)
                        <div>
                            <div class="flex items-center justify-between text-sm"><span class="text-slate-600">{{ $r['label'] }}</span><span class="font-medium tabular-nums text-slate-700">{{ $money($r['amount']) }} <span class="ml-1 text-xs text-slate-400">{{ $r['pct'] }}%</span></span></div>
                            <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-amber-500" style="width: {{ $r['pct'] }}%"></div></div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3 flex justify-between border-t border-slate-100 pt-3 text-sm font-semibold"><span class="text-slate-600">Total</span><span class="tabular-nums text-slate-800">{{ $money($aging['total']) }}</span></div>
            </div>

            {{-- Quick Actions --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Quick Actions</h2>
                <div class="mt-3 grid grid-cols-3 gap-3">
                    @php
                        $qa = [
                            ['Add Income', 'income', 'bg-green-500', 'M12 4v16m0-16l-4 4m4-4l4 4'],
                            ['Add Expense', 'expense', 'bg-red-500', 'M12 20V4m0 16l-4-4m4 4l4-4'],
                            ['Transfer', 'transfer', 'bg-blue-500', 'M8 7h12m0 0l-4-4m4 4l-4 4M16 17H4m0 0l4 4m-4-4l4-4'],
                        ];
                        $links = [
                            ['Receivable', 'finance.receivables', 'bg-amber-500', 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m3-4a3 3 0 116 0v6a2 2 0 002 2h2a2 2 0 002-2v-6a3 3 0 00-3-3h-8z'],
                            ['Payable', 'finance.payables', 'bg-cyan-500', 'M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                            ['Chart of Accounts', 'finance.chart-of-accounts', 'bg-violet-500', 'M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z'],
                        ];
                    @endphp
                    @foreach ($qa as [$label, $type, $color, $icon])
                        <button wire:click="openModal('{{ $type }}')" class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 p-3 text-center transition hover:border-blue-300 hover:bg-blue-50">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full {{ $color }} text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
                            <span class="text-xs font-medium text-slate-600">{{ $label }}</span>
                        </button>
                    @endforeach
                    @foreach ($links as [$label, $route, $color, $icon])
                        <a href="{{ route($route) }}" wire:navigate class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 p-3 text-center transition hover:border-blue-300 hover:bg-blue-50">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full {{ $color }} text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
                            <span class="text-xs font-medium text-slate-600">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    {{-- New Transaction modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Transaction</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="flex gap-2">
                        @foreach (['income' => 'Income', 'expense' => 'Expense', 'transfer' => 'Transfer'] as $key => $label)
                            <button type="button" wire:click="$set('txType', '{{ $key }}')" class="flex-1 rounded-lg border px-3 py-2 text-sm font-medium {{ $txType === $key ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">{{ $label }}</button>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Amount *</label><input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">Category *</label><input type="text" wire:model="category" list="finCats" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" placeholder="e.g. Sales, Rent">
                            <datalist id="finCats">@foreach ($categories as $c)<option value="{{ $c }}">@endforeach</datalist>
                            @error('category')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">{{ $txType === 'transfer' ? 'From Account' : 'Account' }}</label><select wire:model="bankAccountId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="">— Select —</option>@foreach ($banks as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                        @if ($txType === 'transfer')
                            <div><label class="block text-sm font-medium text-slate-700">To Account</label><select wire:model="toBankAccountId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="">— Select —</option>@foreach ($banks as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select>@error('toBankAccountId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        @else
                            <div><label class="block text-sm font-medium text-slate-700">Payee / Source</label><input type="text" wire:model="payee" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        @endif
                        <div><label class="block text-sm font-medium text-slate-700">Payment Method</label><select wire:model="paymentMethod" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($payMethods as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Date *</label><input type="date" wire:model="transaction_date" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-sm font-medium text-slate-700">Status</label><select wire:model="status" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="completed">Completed</option><option value="pending">Pending</option></select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Reference</label><input type="text" wire:model="reference" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Description</label><textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                        <button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Transaction</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
