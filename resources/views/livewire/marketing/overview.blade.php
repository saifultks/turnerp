@php $nf = fn ($v) => number_format((float) $v); @endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Marketing Overview</h1>
            <p class="text-sm text-slate-500">Manage campaigns and engage with your B2C &amp; B2B customers</p>
        </div>
        @can('marketing.manage')
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('marketing.contacts') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M12 12V4m0 0L8 8m4-4l4 4"/></svg>Upload Contacts</a>
            <button wire:click="importFromCustomers" wire:confirm="Import all customers & B2B clients into marketing contacts?" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v12m0 0l4-4m-4 4l-4-4M4 20h16"/></svg>Import from Customers</button>
            <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Create Campaign</button>
        </div>
        @endcan
    </div>

    {{-- KPIs --}}
    <div class="mb-5 grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-6">
        <x-stat-card label="Total Contacts" :value="$nf($kpis['contacts'])" iconBg="bg-blue-500" :delta="$kpis['contacts_delta']" deltaLabel="vs last 7 days" iconPath="M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z" />
        <x-stat-card label="B2C Contacts" :value="$nf($kpis['b2c'])" iconBg="bg-green-500" :delta="$kpis['b2c_delta']" deltaLabel="vs last 7 days" iconPath="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0" />
        <x-stat-card label="B2B Contacts" :value="$nf($kpis['b2b'])" iconBg="bg-violet-500" :delta="$kpis['b2b_delta']" deltaLabel="vs last 7 days" iconPath="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M15 9h.01M15 13h.01" />
        <x-stat-card label="Campaigns Sent" :value="$nf($kpis['sent'])" iconBg="bg-amber-500" :delta="$kpis['sent_delta']" deltaLabel="vs last 7 days" iconPath="M22 2L11 13M22 2l-7 20-4-9-9-4 20-7z" />
        <x-stat-card label="Total Reach" :value="$nf($kpis['reach'])" iconBg="bg-rose-500" :delta="$kpis['reach_delta']" deltaLabel="vs last 7 days" iconPath="M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z" />
        <x-stat-card label="Conversions" :value="$nf($kpis['conversions'])" iconBg="bg-cyan-500" :delta="$kpis['conversions_delta']" deltaLabel="vs last 7 days" iconPath="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
    </div>

    {{-- Grow audience banner (client-dismissable) --}}
    @can('marketing.manage')
    <div x-data="{ show: true }" x-show="show" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-violet-50 p-4 ring-1 ring-violet-100">
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-lg bg-violet-500 text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7v10a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-6l-2-2H5a2 2 0 00-2 2z"/></svg></span>
            <div><div class="text-sm font-semibold text-slate-800">Grow your audience</div><div class="text-xs text-slate-500">Upload your customer data or import from existing customers to start marketing.</div></div>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('marketing.contacts') }}" wire:navigate class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Upload Contacts</a>
            <button wire:click="importFromCustomers" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Import from Customers</button>
            <button @click="show = false" class="rounded-md p-1.5 text-slate-400 hover:bg-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
    </div>
    @endcan

    <x-marketing-nav active="overview" />

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
        {{-- Left 2/3 --}}
        <div class="space-y-5 xl:col-span-2">
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                {{-- Campaign Performance --}}
                <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-semibold text-slate-800">Campaign Performance</h2>
                        <select wire:model.live="rangeDays" class="rounded-lg border-slate-200 py-1 text-xs"><option value="7">Last 7 Days</option><option value="30">Last 30 Days</option><option value="90">Last 90 Days</option></select>
                    </div>
                    <div class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Sent</span>
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-green-500"></span>Delivered</span>
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-violet-500"></span>Opened</span>
                        <span class="flex items-center gap-1.5 text-slate-500"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Clicked</span>
                    </div>
                    <svg viewBox="0 0 {{ $chart['w'] }} {{ $chart['h'] }}" class="mt-2 w-full" style="height:230px" preserveAspectRatio="none">
                        @foreach ([0,0.25,0.5,0.75,1] as $g)<line x1="0" y1="{{ 24 + $g*($chart['h']-48) }}" x2="{{ $chart['w'] }}" y2="{{ 24 + $g*($chart['h']-48) }}" stroke="#f1f5f9"/>@endforeach
                        <polyline points="{{ $chart['sent'] }}" fill="none" stroke="#3b82f6" stroke-width="2.5"/>
                        <polyline points="{{ $chart['delivered'] }}" fill="none" stroke="#22c55e" stroke-width="2.5"/>
                        <polyline points="{{ $chart['opened'] }}" fill="none" stroke="#8b5cf6" stroke-width="2.5"/>
                        <polyline points="{{ $chart['clicked'] }}" fill="none" stroke="#f59e0b" stroke-width="2.5"/>
                    </svg>
                    <div class="mt-1 flex justify-between text-[10px] text-slate-400">@foreach ($chart['labels'] as $l)<span>{{ $l }}</span>@endforeach</div>
                </div>

                {{-- Channel Breakdown --}}
                <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                    <h2 class="text-base font-semibold text-slate-800">Campaign Channel Breakdown</h2>
                    <div class="mt-3 flex items-center gap-4">
                        <svg viewBox="0 0 120 120" class="h-32 w-32 shrink-0">
                            <g transform="rotate(-90 60 60)">
                                <circle cx="60" cy="60" r="54" fill="none" stroke="#f1f5f9" stroke-width="12"/>
                                @foreach ($donut['slices'] as $s)<circle cx="60" cy="60" r="54" fill="none" stroke="{{ $s['color'] }}" stroke-width="12" stroke-dasharray="{{ $s['dash'] }} {{ $s['gap'] }}" stroke-dashoffset="{{ $s['offset'] }}"/>@endforeach
                            </g>
                            <text x="60" y="58" text-anchor="middle" class="fill-slate-800 text-[16px] font-bold">{{ $donut['total'] }}</text>
                            <text x="60" y="72" text-anchor="middle" class="fill-slate-400 text-[7px]">Total Campaigns</text>
                        </svg>
                        <div class="flex-1 space-y-1.5 text-xs">
                            @forelse ($donut['slices'] as $s)
                                <div class="flex items-center justify-between"><span class="flex items-center gap-1.5 text-slate-600"><span class="h-2 w-2 rounded-full" style="background:{{ $s['color'] }}"></span>{{ $s['label'] }}</span><span class="tabular-nums text-slate-500">{{ $s['value'] }} ({{ $s['pct'] }}%)</span></div>
                            @empty<p class="py-4 text-center text-slate-400">No campaigns yet.</p>@endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Campaigns table --}}
            <div class="rounded-2xl bg-white ring-1 ring-slate-200">
                <div class="flex gap-1 border-b border-slate-100 px-4 pt-2">
                    @foreach (['recent' => 'Recent Campaigns', 'scheduled' => 'Scheduled Campaigns', 'drafts' => 'Drafts'] as $key => $label)
                        <button wire:click="$set('tab', '{{ $key }}')" class="border-b-2 px-3 py-2.5 text-sm font-medium {{ $tab === $key ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                            <tr><th class="px-4 py-2.5">Campaign Name</th><th class="px-4 py-2.5">Type</th><th class="px-4 py-2.5">Audience</th><th class="px-4 py-2.5">Channel</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Sent / Scheduled</th><th class="px-4 py-2.5 text-right">Open Rate</th><th class="px-4 py-2.5 text-right">Click Rate</th><th class="px-4 py-2.5 text-right">Conversions</th><th class="px-4 py-2.5 text-right">Action</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($campaigns as $c)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-4 py-2.5"><div class="font-medium text-slate-700">{{ $c->name }}</div><div class="text-xs text-slate-400">{{ \Illuminate\Support\Str::limit($c->message, 32) }}</div></td>
                                    <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->audience_type === 'b2b' ? 'bg-violet-100 text-violet-700' : 'bg-green-100 text-green-700' }}">{{ strtoupper($c->audience_type) }}</span></td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-600">{{ $nf($c->recipients) }}<div class="text-[11px] text-slate-400">{{ $c->segment?->label() }}</div></td>
                                    <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->channel->color() }}">{{ $c->channel->label() }}</span></td>
                                    <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->statusColor() }}">{{ ucfirst($c->status) }}</span></td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $c->sent_at?->format('M j, Y') ?? $c->scheduled_at?->format('M j, Y') ?? '—' }}<div class="text-[11px] text-slate-400">{{ $c->sent_at?->format('h:i A') ?? $c->scheduled_at?->format('h:i A') }}</div></td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $c->status === 'sent' ? $c->openRate().'%' : '—' }}<div class="text-[11px] text-slate-400">{{ $c->status === 'sent' ? $nf($c->opened) : '' }}</div></td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $c->status === 'sent' ? $c->clickRate().'%' : '—' }}<div class="text-[11px] text-slate-400">{{ $c->status === 'sent' ? $nf($c->clicked) : '' }}</div></td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $c->status === 'sent' ? $c->conversionRate().'%' : '—' }}<div class="text-[11px] text-slate-400">{{ $c->status === 'sent' ? $nf($c->conversions) : '' }}</div></td>
                                    <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                        @can('marketing.manage')
                                            @if ($c->status !== 'sent')<button wire:click="send({{ $c->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Send</button>@endif
                                            <button wire:click="delete({{ $c->id }})" wire:confirm="Delete this campaign?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="px-4 py-12 text-center text-slate-400">No {{ $tab }} campaigns.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-100 px-4 py-3">{{ $campaigns->links() }}</div>
            </div>
        </div>

        {{-- Right 1/3 --}}
        <div class="space-y-5">
            {{-- Audience Summary --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Audience Summary</h2><a href="{{ route('marketing.contacts') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
                <div class="mt-3 space-y-3 text-sm">
                    <div class="flex justify-between border-b border-slate-100 pb-2"><span class="text-slate-500">Total Contacts</span><span class="font-semibold tabular-nums text-slate-800">{{ $nf($audience['total']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">B2C Contacts</span><span class="tabular-nums text-slate-700">{{ $nf($audience['b2c']) }} <span class="text-xs text-slate-400">({{ $audience['b2c_pct'] }}%)</span></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">B2B Contacts</span><span class="tabular-nums text-slate-700">{{ $nf($audience['b2b']) }} <span class="text-xs text-slate-400">({{ $audience['b2b_pct'] }}%)</span></span></div>
                    <div class="flex justify-between"><span class="text-slate-500">New Contacts (This Week)</span><span class="tabular-nums font-medium text-green-600">{{ $nf($audience['new_week']) }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Unsubscribed</span><span class="tabular-nums text-red-500">{{ $nf($audience['unsubscribed']) }}</span></div>
                </div>
            </div>

            {{-- Top Performing Campaign --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between"><h2 class="text-base font-semibold text-slate-800">Top Performing Campaign</h2><a href="{{ route('marketing.analytics') }}" wire:navigate class="text-xs font-semibold text-blue-600">View All</a></div>
                @if ($top)
                    <div class="mt-3 flex items-center gap-2"><span class="text-sm font-semibold text-slate-800">{{ $top->name }}</span><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $top->statusColor() }}">{{ ucfirst($top->status) }}</span></div>
                    <div class="text-xs text-slate-400">{{ $top->channel->label() }} Campaign · {{ $top->sent_at?->format('M j, Y') }}</div>
                    <div class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between"><span class="text-slate-500">Recipients</span><span class="tabular-nums text-slate-700">{{ $nf($top->recipients) }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Opened</span><span class="tabular-nums text-slate-700">{{ $nf($top->opened) }} <span class="text-xs text-slate-400">({{ $top->openRate() }}%)</span></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Clicked</span><span class="tabular-nums text-slate-700">{{ $nf($top->clicked) }} <span class="text-xs text-slate-400">({{ $top->clickRate() }}%)</span></span></div>
                        <div class="flex justify-between"><span class="text-slate-500">Conversions</span><span class="tabular-nums text-slate-700">{{ $nf($top->conversions) }} <span class="text-xs text-slate-400">({{ $top->conversionRate() }}%)</span></span></div>
                    </div>
                    <a href="{{ route('marketing.analytics') }}" wire:navigate class="mt-4 block rounded-lg border border-slate-200 py-2 text-center text-sm font-semibold text-blue-600 hover:bg-blue-50">View Campaign Report</a>
                @else
                    <p class="py-8 text-center text-sm text-slate-400">No sent campaigns yet.</p>
                @endif
            </div>

            {{-- Quick Actions --}}
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Quick Actions</h2>
                <div class="mt-3 grid grid-cols-3 gap-3">
                    @php
                        $qa = [
                            ['Create Email Campaign', 'email', 'bg-blue-500', 'M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z'],
                            ['Create SMS Campaign', 'sms', 'bg-sky-500', 'M8 10h.01M12 10h.01M16 10h.01M21 12a8 8 0 01-11.3 7.3L3 21l1.7-6.7A8 8 0 1121 12z'],
                            ['Create WhatsApp Campaign', 'whatsapp', 'bg-green-500', 'M21 12a8 8 0 01-11.3 7.3L3 21l1.7-6.7A8 8 0 1121 12z'],
                        ];
                        $links = [
                            ['Create Segment', 'marketing.segments', 'bg-violet-500', 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0'],
                            ['Upload Contacts', 'marketing.contacts', 'bg-amber-500', 'M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M12 12V4m0 0L8 8m4-4l4 4'],
                            ['View Campaign Analytics', 'marketing.analytics', 'bg-rose-500', 'M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z'],
                        ];
                    @endphp
                    @can('marketing.manage')
                        @foreach ($qa as [$label, $ch, $color, $icon])
                            <button wire:click="createWith('{{ $ch }}')" class="flex flex-col items-center gap-2 rounded-xl border border-slate-200 p-3 text-center transition hover:border-blue-300 hover:bg-blue-50">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full {{ $color }} text-white"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
                                <span class="text-xs font-medium text-slate-600">{{ $label }}</span>
                            </button>
                        @endforeach
                    @endcan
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

    {{-- Create Campaign modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Create Campaign</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Campaign Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Channel</label><select wire:model="channel" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($channels as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Audience Type</label><select wire:model="audienceType" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="b2c">B2C</option><option value="b2b">B2B</option></select></div>
                        <div class="col-span-2"><label class="block text-sm font-medium text-slate-700">Segment</label><select wire:model="segment" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($segments as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                        <div class="col-span-2"><label class="block text-sm font-medium text-slate-700">Schedule (optional)</label><input type="datetime-local" wire:model="scheduleAt" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('scheduleAt')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<p class="mt-1 text-[11px] text-slate-400">Leave empty to save as draft.</p></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Message *</label><textarea wire:model="message" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>@error('message')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Campaign</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
