@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $m = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div class="mx-auto max-w-3xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('reports.index') }}" wire:navigate class="text-sm text-blue-600 hover:text-blue-800">← Reports</a><h1 class="text-xl font-bold text-slate-900">Profit &amp; Loss</h1></div>
        <div class="flex items-center gap-2">
            <input type="date" wire:model.live="dateFrom" class="rounded-md border-slate-300 text-sm shadow-sm">
            <span class="text-slate-400">–</span>
            <input type="date" wire:model.live="dateTo" class="rounded-md border-slate-300 text-sm shadow-sm">
        </div>
    </div>

    <div class="rounded-xl bg-white p-6 ring-1 ring-slate-200">
        <dl class="divide-y divide-slate-100 text-sm">
            <div class="flex justify-between py-2"><dt class="text-slate-600">Delivered Revenue</dt><dd class="tabular-nums font-medium text-green-600">{{ $m($d['revenue']) }}</dd></div>
            <div class="flex justify-between py-2"><dt class="text-slate-600">Cost of Goods Sold (COGS)</dt><dd class="tabular-nums text-red-600">− {{ $m($d['cogs']) }}</dd></div>
            <div class="flex justify-between py-2"><dt class="text-slate-600">Delivery Charges</dt><dd class="tabular-nums text-red-600">− {{ $m($d['deliveryCost']) }}</dd></div>
            <div class="flex justify-between border-t-2 border-slate-200 py-2 font-semibold"><dt class="text-slate-800">Gross Profit</dt><dd class="tabular-nums {{ $d['gross'] >= 0 ? 'text-slate-900' : 'text-red-600' }}">{{ $m($d['gross']) }}</dd></div>
            <div class="flex justify-between py-2"><dt class="text-slate-600">Other Income</dt><dd class="tabular-nums text-green-600">+ {{ $m($d['otherIncome']) }}</dd></div>
            <div class="flex justify-between py-2"><dt class="text-slate-600">Operating Expenses</dt><dd class="tabular-nums text-red-600">− {{ $m($d['expenses']) }}</dd></div>
            <div class="flex justify-between border-t-2 border-slate-300 py-3 text-base font-bold"><dt class="text-slate-900">Net Profit</dt><dd class="tabular-nums {{ $d['net'] >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $m($d['net']) }}</dd></div>
        </dl>
    </div>

    @if ($d['expenseByCategory']->isNotEmpty())
        <div class="mt-5 rounded-xl bg-white p-6 ring-1 ring-slate-200">
            <h3 class="text-sm font-semibold text-slate-700">Expenses by Category</h3>
            <table class="mt-3 min-w-full text-sm">
                <tbody class="divide-y divide-slate-100">
                    @foreach ($d['expenseByCategory'] as $row)
                        <tr><td class="py-2 text-slate-600">{{ $row->category }}</td><td class="py-2 text-right tabular-nums text-red-600">{{ $m($row->total) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
