@props(['active' => 'general'])
@php
    $tabs = [
        'general' => ['General', 'settings.general'],
        'profile' => ['Profile', 'settings.profile'],
        'users' => ['Users & Roles', 'settings.users'],
        'warehouses' => ['Warehouses', 'inventory.warehouses'],
        'payment-methods' => ['Payment Methods', 'settings.payment-methods'],
        'invoice' => ['Invoice', 'settings.invoice'],
        'login' => ['Login Page', 'settings.login'],
        'notifications' => ['Notifications', 'settings.notifications'],
        'email-templates' => ['Email Templates', 'settings.email-templates'],
        'system-preferences' => ['System Preferences', 'settings.system-preferences'],
        'integrations' => ['Integrations', 'settings.integrations'],
        'messages' => ['Message Log', 'settings.messages'],
        'backup' => ['Backup & Restore', 'settings.backup'],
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
