@props(['active' => 'index'])
@php
    $tabs = [
        'index'    => ['Purchases',  'purchases.index'],
        'vendors'  => ['Vendors',    'purchases.vendors'],
        'payments' => ['Payments',   'purchases.payments'],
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
