@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-slate-100 text-slate-800 antialiased">
@php
    $icons = [
        'dashboard' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        'orders' => 'M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z',
        'pos' => 'M3 10h18M7 15h2m4 0h2M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z',
        'phone' => 'M3 5a2 2 0 012-2h3.28a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.52 5.52l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.72 21 3 14.28 3 6V5z',
        'products' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
        'inventory' => 'M4 7v10a1 1 0 001 1h14a1 1 0 001-1V7M4 7l1.5-3h13L20 7M4 7h16M9 11h6',
        'purchases' => 'M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z',
        'customers' => 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0m8 0a3 3 0 10-2-5.24',
        'b2b' => 'M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M9 17h.01M15 9h.01M15 13h.01M15 17h.01',
        'courier' => 'M3 13V6a1 1 0 011-1h10a1 1 0 011 1v7m0 0h3l3 3v2a1 1 0 01-1 1h-1M3 13v3a1 1 0 001 1h1m0 0a2 2 0 104 0m9 0a2 2 0 11-4 0',
        'returns' => 'M4 4v5h5M4 9a8 8 0 1116 0',
        'reports' => 'M9 19v-6m4 6V9m4 10V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z',
        'finance' => 'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m3-4a3 3 0 116 0v6a2 2 0 002 2h2a2 2 0 002-2v-6a3 3 0 00-3-3h-8z',
        'marketing' => 'M11 5.882V19.24a1 1 0 01-1.553.832l-4.553-3.04A1 1 0 003.343 16H2a1 1 0 01-1-1v-4a1 1 0 011-1h1.343a1 1 0 00.553-.168l4.553-3.04A1 1 0 0111 5.882zM18 8a4 4 0 010 8',
        'settings' => 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z',
    ];
    // [icon, label, route, permission, badge, feature]  — feature null = core (always on)
    $nav = [
        ['dashboard', 'Dashboard', 'dashboard', null, null, null],
        ['orders', 'Orders', 'orders.index', 'orders.view', null, null],
        ['pos', 'POS', 'pos.index', 'orders.create', null, 'pos'],
        ['phone', 'Follow-up Center', 'follow-ups.index', 'followups.view', 'followups', null],
        ['products', 'Products', 'products.index', 'products.view', null, null],
        ['inventory', 'Inventory', 'inventory.index', 'inventory.view', null, null],
        ['purchases', 'Purchases', 'purchases.index', 'inventory.view', null, 'purchases'],
        ['customers', 'Customers', 'customers.index', 'customers.view', null, null],
        ['b2b', 'B2B', 'b2b.index', 'b2b.view', null, 'b2b'],
        ['courier', 'Courier', 'courier.index', 'couriers.view', null, 'courier'],
        ['returns', 'Returns & Exchange', 'returns.index', 'returns.view', null, 'returns'],
        ['reports', 'Reports', 'reports.index', 'reports.view', null, 'reports'],
        ['finance', 'Finance', 'finance.index', 'finance.view', null, 'finance'],
        ['marketing', 'Marketing', 'marketing.index', 'marketing.view', null, 'marketing'],
        ['settings', 'Settings', 'settings.general', 'settings.manage', null, null],
    ];
    $followupBadge = \App\Models\Order::query()->whereIn('status', collect(\App\Enums\OrderStatus::followUpStatuses())->map->value->all())->count();
    $company = auth()->user()?->company;
@endphp

@if (session('impersonator_id'))
    <div class="flex items-center justify-center gap-3 bg-amber-500 px-4 py-1.5 text-center text-xs font-medium text-white">
        <span>You are viewing <b>{{ $company?->name }}</b> as {{ auth()->user()->name }} (impersonation).</span>
        <a href="{{ route('impersonate.stop') }}" class="rounded bg-white/20 px-2 py-0.5 font-semibold hover:bg-white/30">Exit to Platform</a>
    </div>
@endif

<div x-data="{ sidebarOpen: false }" class="min-h-full">
    {{-- Overlay (mobile) --}}
    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 z-30 bg-slate-900/30 lg:hidden"></div>

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col border-r border-slate-200 bg-white transition-transform lg:translate-x-0"
           :class="sidebarOpen && 'translate-x-0'">
        <div class="flex h-16 items-center gap-2.5 border-b border-slate-100 px-5">
            @if ($company?->logo_path)
                <img src="{{ \Illuminate\Support\Facades\Storage::url($company->logo_path) }}" alt="{{ $company->name }}" class="h-9 w-auto max-h-9 object-contain">
            @else
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-600 text-base font-extrabold text-white">{{ strtoupper(substr($company?->name ?? 'D', 0, 1)) }}</div>
                <div class="leading-tight">
                    <div class="text-sm font-extrabold tracking-tight text-slate-900">{{ \Illuminate\Support\Str::limit($company?->name ?? 'DTEX', 14) }}</div>
                    <div class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">Commerce ERP</div>
                </div>
            @endif
        </div>

        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-3 text-sm">
            @foreach ($nav as [$icon, $label, $route, $perm, $badge, $feature])
                @continue($perm && ! auth()->user()->can($perm))
                @continue($feature && ! auth()->user()->canUseFeature($feature))
                @php
                    $exists = \Illuminate\Support\Facades\Route::has($route);
                    $active = $exists && (request()->routeIs($route) || request()->routeIs(\Illuminate\Support\Str::before($route, '.').'.*'));
                    $href = $exists ? route($route) : '#';
                @endphp
                <a href="{{ $href }}" @if($exists) wire:navigate @endif
                   class="group flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition
                          {{ $active ? 'bg-blue-50 text-blue-700' : ($exists ? 'text-slate-600 hover:bg-slate-50' : 'text-slate-400') }}">
                    <span class="relative flex h-5 w-5 items-center justify-center {{ $active ? 'text-blue-600' : 'text-slate-400 group-hover:text-slate-500' }}">
                        @if($active)<span class="absolute -left-3 h-6 w-1 rounded-r bg-blue-600"></span>@endif
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icons[$icon] }}"/></svg>
                    </span>
                    <span class="flex-1">{{ $label }}</span>
                    @if ($badge === 'followups' && $followupBadge > 0)
                        <span class="rounded-full bg-blue-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ $followupBadge }}</span>
                    @elseif (! $exists)
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-semibold uppercase text-slate-400">soon</span>
                    @endif
                </a>
            @endforeach
        </nav>

        {{-- Plan + help cards --}}
        <div class="space-y-3 border-t border-slate-100 p-3">
            <div class="rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 p-3 text-white">
                <div class="text-[10px] font-medium uppercase tracking-wide text-blue-100">Current Plan</div>
                <div class="text-lg font-bold">Enterprise</div>
                <div class="text-[11px] text-blue-100">Valid until 28 Dec, 2026</div>
                <button class="mt-2 w-full rounded-lg bg-white/15 py-1.5 text-xs font-semibold backdrop-blur hover:bg-white/25">Upgrade Plan</button>
            </div>
            <div class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500">
                <div class="font-semibold text-slate-700">Need Help?</div>
                <div class="font-medium text-slate-600">Turn360 Ltd.</div>
                <div>📞 01731857381</div>
                <div class="mt-1 text-[10px] text-slate-400">Dev: Saiful Islam Sahin</div>
            </div>
        </div>
    </aside>

    {{-- Main --}}
    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
            <button @click="sidebarOpen = !sidebarOpen" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <div class="relative hidden flex-1 sm:block">
                <svg class="pointer-events-none absolute left-3 top-2.5 h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z"/></svg>
                <input type="search" placeholder="Search anything..." class="w-full max-w-md rounded-lg border-slate-200 bg-slate-50 py-2 pl-10 pr-16 text-sm focus:border-blue-400 focus:bg-white focus:ring-blue-400">
                <span class="absolute right-3 top-2 rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[10px] font-medium text-slate-400">Ctrl + K</span>
            </div>

            <div class="ml-auto flex items-center gap-2 sm:gap-4">
                <button class="relative rounded-full p-2 text-slate-500 hover:bg-slate-100">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                    @if($followupBadge > 0)<span class="absolute right-1 top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-bold text-white">{{ min($followupBadge, 99) }}</span>@endif
                </button>

                <div class="hidden items-center gap-2 border-l border-slate-200 pl-4 sm:flex">
                    <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3M3 11h18M5 5h14a2 2 0 012 2v12a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
                    <div class="leading-tight">
                        <div class="text-xs font-semibold text-slate-700">{{ now()->format('M j, Y') }}</div>
                        <div class="text-[10px] text-slate-400">{{ now()->format('l') }}</div>
                    </div>
                </div>

                <div x-data="{ open: false }" class="relative border-l border-slate-200 pl-3">
                    <button @click="open = !open" class="flex items-center gap-2">
                        <div class="flex h-9 w-9 items-center justify-center rounded-full bg-blue-100 text-sm font-bold text-blue-700">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</div>
                        <div class="hidden text-left leading-tight sm:block">
                            <div class="text-xs font-semibold text-slate-700">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-slate-400">{{ auth()->user()->getRoleNames()->first() ?? 'User' }}</div>
                        </div>
                        <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-48 rounded-lg border border-slate-200 bg-white py-1 shadow-lg">
                        @if(auth()->user()->isPlatformAdmin() && \Illuminate\Support\Facades\Route::has('platform.dashboard'))
                            <a href="{{ route('platform.dashboard') }}" wire:navigate class="block border-b border-slate-100 px-4 py-2 text-sm font-semibold text-indigo-600 hover:bg-slate-50">⚡ Platform Admin</a>
                        @endif
                        @if(\Illuminate\Support\Facades\Route::has('settings.profile'))
                            <a href="{{ route('settings.profile') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">My Profile</a>
                        @endif
                        @if(\Illuminate\Support\Facades\Route::has('billing.index') && auth()->user()->can('settings.manage'))
                            <a href="{{ route('billing.index') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">Billing &amp; Plan</a>
                        @endif
                        @if(\Illuminate\Support\Facades\Route::has('settings.general') && auth()->user()->can('settings.manage'))
                            <a href="{{ route('settings.general') }}" wire:navigate class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50">Settings</a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-left text-sm text-slate-600 hover:bg-slate-50">Logout</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="p-4 sm:p-6">
            {{ $slot }}
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
