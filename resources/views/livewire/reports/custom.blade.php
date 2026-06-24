<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Reports</h1><p class="text-sm text-slate-500">Build a custom report</p></div>
    <x-reports-nav active="custom" />

    <div class="mb-4 flex flex-wrap items-end gap-3 rounded-xl bg-white p-4 ring-1 ring-slate-200">
        <div><label class="block text-sm font-medium text-slate-700">Report</label><select wire:model="reportType" class="mt-1 rounded-md border-slate-300 text-sm shadow-sm"><option value="orders">Orders</option><option value="products">Products</option><option value="customers">Customers</option></select></div>
        <div><label class="block text-sm font-medium text-slate-700">From</label><input type="date" wire:model="dateFrom" class="mt-1 rounded-md border-slate-300 text-sm shadow-sm"></div>
        <div><label class="block text-sm font-medium text-slate-700">To</label><input type="date" wire:model="dateTo" class="mt-1 rounded-md border-slate-300 text-sm shadow-sm"></div>
        <button wire:click="run" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Run Report</button>
        @if ($data)<button wire:click="export" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Export CSV</button>@endif
    </div>

    @if ($data)
        <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr>@foreach ($data['columns'] as $col)<th class="px-4 py-3">{{ $col }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($data['rows'] as $row)<tr class="hover:bg-slate-50">@foreach ($row as $cell)<td class="px-4 py-2.5 text-slate-700">{{ $cell }}</td>@endforeach</tr>
                        @empty<tr><td colspan="{{ count($data['columns']) }}" class="px-4 py-12 text-center text-slate-400">No data in range.</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-2 text-xs text-slate-400">{{ count($data['rows']) }} rows</div>
        </div>
    @else
        <div class="rounded-xl bg-white py-16 text-center text-slate-400 ring-1 ring-slate-200">Choose a report type and date range, then Run Report.</div>
    @endif
</div>
