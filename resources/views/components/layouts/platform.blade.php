@props(['title' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · Platform' : 'Platform' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-slate-100 text-slate-800 antialiased">
@php
    $nav = [
        ['Dashboard', 'platform.dashboard', 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        ['Tenants', 'platform.tenants', 'M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M9 17h.01M15 9h.01M15 13h.01M15 17h.01'],
        ['Plans', 'platform.plans', 'M5 3h14a2 2 0 012 2v14l-7-3-7 3V5a2 2 0 012-2z'],
        ['Payments', 'platform.payments', 'M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
        ['Settings', 'platform.branding', 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z', ['platform.branding', 'platform.email', 'platform.integrations']],
    ];
    $brandName = \App\Support\Brand::name();
    $brandTagline = \App\Support\Brand::tagline();
    $brandLogo = \App\Support\Brand::logoUrl();
@endphp
<div x-data="{ sidebarOpen: false }" class="min-h-full">
    <div x-show="sidebarOpen" @click="sidebarOpen = false" x-cloak class="fixed inset-0 z-30 bg-slate-900/30 lg:hidden"></div>

    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full transform flex-col border-r border-slate-800 bg-slate-900 transition-transform lg:translate-x-0" :class="sidebarOpen && 'translate-x-0'">
        <div class="flex h-16 items-center gap-2.5 border-b border-slate-800 px-5">
            @if ($brandLogo)
                <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="h-9 w-auto max-h-9 rounded-lg bg-white/90 p-0.5 object-contain">
            @else
                <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-500 text-base font-extrabold text-white">{{ \App\Support\Brand::initial() }}</div>
            @endif
            <div class="leading-tight"><div class="text-sm font-extrabold tracking-tight text-white">{{ $brandName }}</div><div class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">Super Admin</div></div>
        </div>
        <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-3 text-sm">
            @foreach ($nav as $item)
                @php [$label, $route, $icon] = $item; $active = request()->routeIs(...($item[3] ?? [$route])); @endphp
                <a href="{{ route($route) }}" wire:navigate class="group flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium transition {{ $active ? 'bg-indigo-500/20 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                    <svg class="h-5 w-5 {{ $active ? 'text-indigo-300' : 'text-slate-400' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>
        <div class="border-t border-slate-800 p-3 text-xs text-slate-400">
            <div class="font-semibold text-slate-200">{{ auth()->user()->name }}</div>
            <div>{{ auth()->user()->email }}</div>
        </div>
    </aside>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200 bg-white px-4 sm:px-6">
            <button @click="sidebarOpen = !sidebarOpen" class="rounded-md p-2 text-slate-500 hover:bg-slate-100 lg:hidden"><svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <div class="ml-auto flex items-center gap-3">
                <form method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="rounded-lg border border-slate-200 px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Logout</button></form>
            </div>
        </header>
        <main class="p-4 sm:p-6">
            @if (session('platform'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('platform') }}</div>@endif
            {{ $slot }}
        </main>
    </div>
</div>
@livewireScripts
</body>
</html>
