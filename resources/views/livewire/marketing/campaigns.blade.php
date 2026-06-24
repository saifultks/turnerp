@php $nf = fn ($v) => number_format((float) $v); @endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Marketing</h1><p class="text-sm text-slate-500">All campaigns</p></div>
        @can('marketing.manage')<button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Create Campaign</button>@endcan
    </div>
    <x-marketing-nav active="campaigns" />

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="flex flex-wrap items-center gap-2 border-b border-slate-100 px-4 py-3">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Search campaigns…" class="w-full max-w-xs rounded-lg border-slate-200 text-sm">
            <select wire:model.live="status" class="rounded-lg border-slate-200 py-2 text-sm"><option value="">All Status</option><option value="sent">Sent</option><option value="scheduled">Scheduled</option><option value="draft">Draft</option></select>
            <select wire:model.live="channelFilter" class="rounded-lg border-slate-200 py-2 text-sm"><option value="">All Channels</option>@foreach ($channels as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Campaign</th><th class="px-4 py-2.5">Type</th><th class="px-4 py-2.5">Channel</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Recipients</th><th class="px-4 py-2.5 text-right">Open</th><th class="px-4 py-2.5 text-right">Click</th><th class="px-4 py-2.5 text-right">Conv.</th><th class="px-4 py-2.5 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($campaigns as $c)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5"><div class="font-medium text-slate-700">{{ $c->name }}</div><div class="text-xs text-slate-400">{{ $c->sent_at?->format('M j, Y') ?? $c->scheduled_at?->format('M j, Y') ?? 'Draft' }}</div></td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->audience_type === 'b2b' ? 'bg-violet-100 text-violet-700' : 'bg-green-100 text-green-700' }}">{{ strtoupper($c->audience_type) }}</span></td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->channel->color() }}">{{ $c->channel->label() }}</span></td>
                            <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $c->statusColor() }}">{{ ucfirst($c->status) }}</span></td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $nf($c->recipients) }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $c->status === 'sent' ? $c->openRate().'%' : '—' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $c->status === 'sent' ? $c->clickRate().'%' : '—' }}</td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $c->status === 'sent' ? $nf($c->conversions) : '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">@can('marketing.manage')@if ($c->status !== 'sent')<button wire:click="send({{ $c->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Send</button>@endif<button wire:click="delete({{ $c->id }})" wire:confirm="Delete this campaign?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>@endcan</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-4 py-12 text-center text-slate-400">No campaigns found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $campaigns->links() }}</div>
    </div>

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
                        <div class="col-span-2"><label class="block text-sm font-medium text-slate-700">Schedule (optional)</label><input type="datetime-local" wire:model="scheduleAt" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('scheduleAt')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Message *</label><textarea wire:model="message" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>@error('message')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Campaign</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
