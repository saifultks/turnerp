@php $nf = fn ($v) => number_format((float) $v); @endphp
<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Marketing</h1><p class="text-sm text-slate-500">Campaign analytics &amp; performance</p></div>
    <x-marketing-nav active="analytics" />

    <div class="mb-5 grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-6">
        <x-stat-card label="Total Reach" :value="$nf($kpis['recipients'])" iconBg="bg-blue-500" iconPath="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0" />
        <x-stat-card label="Delivered" :value="$nf($kpis['delivered'])" iconBg="bg-green-500" iconPath="M5 13l4 4L19 7" />
        <x-stat-card label="Delivery Rate" :value="$kpis['delivery_rate'].'%'" iconBg="bg-emerald-500" iconPath="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Open Rate" :value="$kpis['open_rate'].'%'" iconBg="bg-violet-500" iconPath="M15 12a3 3 0 11-6 0 3 3 0 016 0z M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z" />
        <x-stat-card label="Click Rate" :value="$kpis['click_rate'].'%'" iconBg="bg-amber-500" iconPath="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5M7.188 2.239l.777 2.897M5.136 7.965l-2.898-.777M13.95 4.05l-2.122 2.122m-5.657 5.656l-2.12 2.122" />
        <x-stat-card label="Conversion Rate" :value="$kpis['conversion_rate'].'%'" iconBg="bg-rose-500" iconPath="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
    </div>

    <div class="mb-5 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="text-base font-semibold text-slate-800">Performance by Channel</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="py-2">Channel</th><th class="py-2 text-right">Campaigns</th><th class="py-2 text-right">Recipients</th><th class="py-2 text-right">Open Rate</th><th class="py-2 text-right">Click Rate</th><th class="py-2 text-right">Conversion</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($byChannel as $c)
                        <tr><td class="py-2.5"><span class="flex items-center gap-2 font-medium text-slate-700"><span class="h-2.5 w-2.5 rounded-full" style="background:{{ $c['color'] }}"></span>{{ $c['label'] }}</span></td>
                            <td class="py-2.5 text-right tabular-nums text-slate-600">{{ $c['campaigns'] }}</td>
                            <td class="py-2.5 text-right tabular-nums text-slate-600">{{ $nf($c['recipients']) }}</td>
                            <td class="py-2.5 text-right tabular-nums text-slate-600">{{ $c['open'] }}%</td>
                            <td class="py-2.5 text-right tabular-nums text-slate-600">{{ $c['click'] }}%</td>
                            <td class="py-2.5 text-right tabular-nums text-slate-600">{{ $c['conv'] }}%</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-slate-400">No sent campaigns yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="border-b border-slate-100 px-5 py-3"><h2 class="text-base font-semibold text-slate-800">Top Campaigns by Opens</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Campaign</th><th class="px-4 py-2.5">Channel</th><th class="px-4 py-2.5 text-right">Recipients</th><th class="px-4 py-2.5 text-right">Opened</th><th class="px-4 py-2.5 text-right">Clicked</th><th class="px-4 py-2.5 text-right">Conversions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($top as $c)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $c->name }}<div class="text-xs text-slate-400">{{ $c->sent_at?->format('M j, Y') }}</div></td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->channel->color() }}">{{ $c->channel->label() }}</span></td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $nf($c->recipients) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $nf($c->opened) }} <span class="text-xs text-slate-400">({{ $c->openRate() }}%)</span></td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $nf($c->clicked) }} <span class="text-xs text-slate-400">({{ $c->clickRate() }}%)</span></td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $nf($c->conversions) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No campaign data yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
