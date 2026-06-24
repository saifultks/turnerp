@props(['active' => 'dashboard'])
@php
    $tabs = [
        'dashboard' => ['Dashboard', 'b2b.index'],
        'sales' => ['Sales', 'b2b.orders'],
        'followups' => ['Follow-up', 'b2b.followups'],
        'clients' => ['Clients', 'b2b.clients'],
    ];
@endphp
<div class="mb-5 flex gap-1 overflow-x-auto border-b border-slate-200">
    @foreach ($tabs as $key => [$label, $route])
        @if (Route::has($route))
            <a href="{{ route($route) }}" wire:navigate
               class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium {{ $active === $key ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">{{ $label }}</a>
        @endif
    @endforeach
</div>
