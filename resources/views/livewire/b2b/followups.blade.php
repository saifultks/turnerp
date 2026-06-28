@php
    $queues = [
        'fu1' => ['Follow Up 1', 'bg-blue-500'],
        'fu2' => ['Follow Up 2', 'bg-indigo-500'],
        'fu3' => ['Follow Up 3', 'bg-amber-500'],
        'completed' => ['Completed', 'bg-green-500'],
    ];
    $rel = function ($dt) {
        if (! $dt) return ['—', ''];
        $label = $dt->isToday() ? 'Today, '.$dt->format('h:i A') : $dt->format('d M, h:i A');
        return [$label, $dt->isPast() && ! $dt->isToday() ? 'text-red-500' : 'text-blue-500'];
    };
@endphp
<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">B2B Follow-up</h1><p class="text-sm text-slate-500">Follow up wholesale clients by stage</p></div>
    <x-b2b-nav active="followups" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Queue cards --}}
    <div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($queues as $key => [$label, $bar])
            <button wire:click="setQueue('{{ $key }}')" class="rounded-xl bg-white p-4 text-left ring-1 transition {{ $queue === $key ? 'ring-2 ring-indigo-400' : 'ring-slate-200 hover:ring-indigo-300' }}">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-medium text-slate-500">{{ $label }}</span>
                    <span class="h-2.5 w-2.5 rounded-full {{ $bar }}"></span>
                </div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-slate-800">{{ $counts[$key] }}</div>
            </button>
        @endforeach
    </div>

    <div class="mb-4"><input type="search" wire:model.live.debounce.400ms="search" placeholder="Search order, client…" class="w-72 rounded-md border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Order</th><th class="px-4 py-3">Client</th><th class="px-4 py-3">Stage</th><th class="px-4 py-3">Next Follow-up</th><th class="px-4 py-3">Last Outcome</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($orders as $o)
                    @php $phone = $o->b2bClient?->phone; $nf = $rel($o->next_follow_up_at); @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $o->order_number }}</td>
                        <td class="px-4 py-3"><div class="text-slate-800">{{ $o->b2bClient?->company_name }}</div><div class="text-xs text-slate-400">{{ $phone }}</div></td>
                        <td class="px-4 py-3">
                            @php $done = $o->follow_ups_count >= 3; $stage = $done ? 'Completed' : 'Follow Up '.($o->follow_ups_count + 1); @endphp
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $done ? 'bg-green-100 text-green-700' : 'bg-indigo-100 text-indigo-800' }}">{{ $stage }}</span>
                        </td>
                        <td class="px-4 py-3 {{ $nf[1] }}">{{ $nf[0] }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $o->latestFollowUp?->outcome?->label() ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-1 text-slate-400">
                                @if ($phone)
                                    <a href="tel:{{ $phone }}" title="Call" class="rounded p-1 hover:bg-blue-50 hover:text-blue-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.3a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.52 5.52l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.7 21 3 14.3 3 6V5z"/></svg></a>
                                    <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', (string) $phone) }}" target="_blank" title="WhatsApp" class="rounded p-1 hover:bg-green-50 hover:text-green-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21l1.6-4A8 8 0 1112 20a8 8 0 01-4-1L3 21z"/></svg></a>
                                @endif
                                @can('b2b.manage')<button wire:click="openModal({{ $o->id }})" class="rounded-md bg-indigo-600 px-3 py-1 text-xs font-semibold text-white hover:bg-indigo-700">Log</button>@endcan
                            </div>
                        </td>
                    </tr>
                @empty<tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No orders in this queue.</td></tr>@endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $orders->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Log B2B Follow-up</h3>
                <form wire:submit="logFollowUp" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Outcome *</label><select wire:model="outcome" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Select…</option>@foreach ($outcomes as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach</select>@error('outcome')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Call note</label><textarea wire:model="call_note" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea></div>
                    <div><label class="block text-sm font-medium text-slate-700">Client response</label><textarea wire:model="customer_response" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea></div>
                    <div><label class="block text-sm font-medium text-slate-700">Next follow-up</label><input type="datetime-local" wire:model="next_follow_up_at" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
