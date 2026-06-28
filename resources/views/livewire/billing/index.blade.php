@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    @if (session('billing'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('billing') }}</div>@endif
    @if (session('error'))<div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Billing &amp; Plan</h1><p class="text-sm text-slate-500">Manage your subscription and payments</p></div>

    {{-- Current subscription --}}
    <div class="mb-5 rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-600 p-5 text-white">
        @if ($subscription && $subscription->isActive())
            <div class="text-sm text-blue-100">Current Plan</div>
            <div class="text-2xl font-bold">{{ $subscription->plan?->name ?? 'Custom' }}</div>
            <div class="mt-1 text-sm text-blue-100">
                Valid until <b>{{ $subscription->ends_at?->format('M j, Y') ?? '—' }}</b>
                @if ($subscription->daysLeft() !== null) · {{ $subscription->daysLeft() }} days left @endif
            </div>
        @else
            <div class="text-2xl font-bold">No Active Subscription</div>
            <div class="mt-1 text-sm text-blue-100">Choose a plan below to activate your account.</div>
        @endif
    </div>

    {{-- Plans --}}
    <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($plans as $p)
            @php
                $isCurrent = $currentPlanId === $p->id;
                $tag = null;
                if (! $isCurrent && $currentPlanPrice !== null) {
                    $tag = (float) $p->monthlyPrice() > $currentPlanPrice ? 'Upgrade' : ((float) $p->monthlyPrice() < $currentPlanPrice ? 'Downgrade' : null);
                }
            @endphp
            <div class="flex flex-col rounded-2xl bg-white p-5 ring-1 {{ $isCurrent ? 'ring-2 ring-blue-500' : 'ring-slate-200' }}">
                <div class="flex items-center justify-between">
                    <div class="text-sm font-semibold text-slate-800">{{ $p->name }}</div>
                    @if ($isCurrent)<span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-semibold text-blue-700">Current</span>
                    @elseif ($tag)<span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $tag === 'Upgrade' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $tag }}</span>@endif
                </div>
                <div class="mt-1"><span class="text-2xl font-bold tabular-nums text-slate-900">{{ $money($p->price) }}</span><span class="text-xs text-slate-400">/ {{ $p->interval }}</span></div>
                <div class="mt-3 flex-1 space-y-1 text-xs text-slate-600">
                    <div>👥 {{ $p->max_users ? $p->max_users.' users' : 'Unlimited users' }}</div>
                    @forelse (($p->features ?? []) as $f)<div class="flex items-start gap-1.5"><span class="text-green-500">✓</span>{{ \App\Support\Features::label($f) }}</div>@empty<div class="text-slate-400">All modules</div>@endforelse
                </div>
                <form method="POST" action="{{ route('billing.checkout') }}" class="mt-4 space-y-2 border-t border-slate-100 pt-3">
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $p->id }}">
                    <label class="block text-xs font-medium text-slate-500">Duration
                        <select name="months" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="1">1 month</option><option value="3">3 months</option><option value="6">6 months</option><option value="12">12 months</option></select>
                    </label>
                    @foreach ($gateways as $gKey => $gLabel)
                        <button type="submit" name="gateway" value="{{ $gKey }}" class="w-full rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700">{{ $isCurrent ? 'Renew' : ($tag ?? 'Pay') }} with {{ $gLabel }}</button>
                    @endforeach
                    <button type="submit" name="gateway" value="manual" class="w-full rounded-lg border border-slate-200 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">{{ $gatewayEnabled ? 'Pay Manually (bank transfer)' : 'Request Invoice (manual)' }}</button>
                </form>
            </div>
        @empty
            <div class="col-span-full rounded-2xl bg-white py-12 text-center text-slate-400 ring-1 ring-slate-200">No plans available. Please contact support.</div>
        @endforelse
    </div>

    @unless ($gatewayEnabled)
        <div class="mb-6 rounded-xl bg-amber-50 p-3 text-xs text-amber-700 ring-1 ring-amber-100">Online payment isn’t configured yet — use “Request Invoice”, pay via bank/bKash, and support will confirm it.</div>
    @endunless

    {{-- Invoices --}}
    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="border-b border-slate-100 px-5 py-3"><h2 class="text-base font-semibold text-slate-800">Invoices</h2></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Invoice</th><th class="px-4 py-2.5">Plan</th><th class="px-4 py-2.5 text-right">Amount</th><th class="px-4 py-2.5">Method</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5">Date</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($invoices as $inv)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $inv->number }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $inv->plan?->name ?? '—' }} · {{ $inv->months }}m</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-700">{{ $money($inv->amount) }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ ucfirst($inv->gateway) }}</td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ ['paid'=>'bg-green-100 text-green-700','pending'=>'bg-amber-100 text-amber-700','failed'=>'bg-red-100 text-red-700','cancelled'=>'bg-slate-100 text-slate-500'][$inv->status] ?? 'bg-slate-100 text-slate-500' }}">{{ ucfirst($inv->status) }}</span></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $inv->created_at->format('M j, Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No invoices yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
