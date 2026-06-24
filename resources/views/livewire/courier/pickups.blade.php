@php $statusBadge = ['requested'=>'bg-amber-100 text-amber-700','scheduled'=>'bg-blue-100 text-blue-700','picked'=>'bg-green-100 text-green-700','cancelled'=>'bg-red-100 text-red-700']; @endphp
<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Courier Management</h1><p class="text-sm text-slate-500">Schedule &amp; track courier pickup requests</p></div>
        @can('couriers.manage')<button wire:click="create" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">New Pickup Request</button>@endcan
    </div>
    <x-courier-nav active="pickups" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Pickup Date</th><th class="px-4 py-3">Courier</th><th class="px-4 py-3">Address</th><th class="px-4 py-3 text-right">Items</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($pickups as $p)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-700">{{ $p->pickup_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $p->courier?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $p->address ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $p->items_count }}</td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $statusBadge[$p->status] ?? 'bg-slate-100 text-slate-600' }}">{{ ucfirst($p->status) }}</span></td>
                        <td class="px-4 py-3 text-right">
                            @can('couriers.manage')
                                @if ($p->status === 'requested')<button wire:click="setStatus({{ $p->id }}, 'scheduled')" class="text-xs font-medium text-blue-600 hover:text-blue-800">Schedule</button>@endif
                                @if (in_array($p->status, ['requested','scheduled']))<button wire:click="setStatus({{ $p->id }}, 'picked')" class="ml-2 text-xs font-medium text-green-600 hover:text-green-800">Picked</button><button wire:click="setStatus({{ $p->id }}, 'cancelled')" class="ml-2 text-xs font-medium text-red-600 hover:text-red-800">Cancel</button>@endif
                                @if (in_array($p->status, ['picked','cancelled']))<span class="text-xs text-slate-300">—</span>@endif
                            @endcan
                        </td>
                    </tr>
                @empty<tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No pickup requests yet.</td></tr>@endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $pickups->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Pickup Request</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Courier</label><select wire:model="courierId" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="">Any courier</option>@foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Pickup date</label><input type="date" wire:model="pickupDate" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('pickupDate')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-sm font-medium text-slate-700">Items count</label><input type="number" min="1" wire:model="itemsCount" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Pickup address</label><input type="text" wire:model="address" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-slate-700">Note</label><textarea wire:model="note" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea></div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Create</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
