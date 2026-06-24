@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Courier Management</h1><p class="text-sm text-slate-500">COD collected vs remitted by courier</p></div>
    <x-courier-nav active="cod" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Courier</th><th class="px-4 py-3 text-right">Collected</th><th class="px-4 py-3 text-right">Remitted</th><th class="px-4 py-3 text-right">Pending</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $r->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $money($r->collected ?? 0) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-green-600">{{ $money($r->remitted ?? 0) }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium text-amber-600">{{ $money($r->pending ?? 0) }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('couriers.manage')
                                @if (($r->pending ?? 0) > 0)
                                    <button wire:click="markRemitted({{ $r->id }})" wire:confirm="Mark all pending COD from {{ $r->name }} as remitted?" class="rounded-md bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 hover:bg-green-100">Mark Remitted</button>
                                @else<span class="text-xs text-slate-300">—</span>@endif
                            @endcan
                        </td>
                    </tr>
                @empty<tr><td colspan="5" class="px-4 py-12 text-center text-slate-400">No COD data yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
