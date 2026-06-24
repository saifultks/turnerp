<div>
    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search product…"
               class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <select wire:model.live="type" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <option value="">All types</option>
            @foreach ($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
        </select>
        <a href="{{ route('inventory.index') }}" wire:navigate class="ml-auto rounded-md bg-slate-100 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-200">Back to Inventory</a>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Product / Variant</th>
                    <th class="px-4 py-3">Warehouse</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3 text-right">Change</th>
                    <th class="px-4 py-3 text-right">Balance</th>
                    <th class="px-4 py-3">By</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($movements as $m)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 text-slate-500">{{ $m->created_at->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $m->variant?->product?->name }} <span class="text-slate-400">· {{ $m->variant?->label() }}</span></td>
                        <td class="px-4 py-3 text-slate-600">{{ $m->warehouse?->name }}</td>
                        <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $m->type->color() }}">{{ $m->type->label() }}</span></td>
                        <td class="px-4 py-3 text-right tabular-nums font-medium {{ $m->quantity >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ $m->balance_after }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $m->user?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">No stock movements yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $movements->links() }}</div>
</div>
