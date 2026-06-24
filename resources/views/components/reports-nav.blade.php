@props(['active' => 'overview'])
@php
    $tabs = [
        'overview' => ['Overview', 'reports.index'],
        'sales' => ['Sales', 'reports.sales'],
        'inventory' => ['Inventory', 'reports.inventory'],
        'customers' => ['Customers', 'reports.customers'],
        'financial' => ['Financial', 'reports.profit-loss'],
        'courier' => ['Courier', 'reports.courier'],
        'returns' => ['Returns & Exchange', 'reports.returns'],
        'custom' => ['Custom', 'reports.custom'],
    ];
@endphp
<div class="mb-5 flex gap-1 overflow-x-auto border-b border-slate-200">
    @foreach ($tabs as $key => [$label, $route])
        @if (Route::has($route))
            <a href="{{ route($route) }}" wire:navigate
               class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium {{ $active === $key ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">{{ $label }}</a>
        @endif
    @endforeach
</div>
