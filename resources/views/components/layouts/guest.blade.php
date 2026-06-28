<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
@php
    $t = app()->bound('currentTenant') ? app('currentTenant') : null;
    $primary  = $t?->primary_color ?: \App\Support\Brand::color();
    $name     = $t?->name ?? \App\Support\Brand::name();
    $logo     = $t?->logo_path;
    $headline = $t ? $t->setting('login_headline') : 'Welcome back 👋';
    $tagline  = $t ? $t->setting('login_tagline')  : 'Sign in to continue to your dashboard.';
    $bgImage  = $t ? $t->setting('login_bg_image') : null;
    $logoUrl  = $logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($logo) : ($t ? null : \App\Support\Brand::logoUrl());
    $bgUrl    = $bgImage ? \Illuminate\Support\Facades\Storage::disk('public')->url($bgImage) : null;
@endphp
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $name }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-slate-100 text-slate-900 antialiased">
    <div class="flex min-h-full">

        {{-- Left brand panel --}}
        <div class="relative hidden w-1/2 flex-col justify-between overflow-hidden p-12 text-white lg:flex"
             style="@if($bgUrl) background-image:linear-gradient(135deg, {{ $primary }}dd, #0f172aee), url('{{ $bgUrl }}'); background-size:cover; background-position:center; @else background-image:linear-gradient(135deg, {{ $primary }}, #0f172a); @endif">
            <div class="flex items-center gap-3">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $name }}" class="h-11 w-auto max-h-11 rounded-lg bg-white/90 p-1 object-contain">
                @else
                    <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white/15 text-lg font-extrabold backdrop-blur">{{ strtoupper(substr($name, 0, 1)) }}</div>
                @endif
                <span class="text-lg font-bold tracking-tight">{{ $name }}</span>
            </div>

            <div class="max-w-md">
                <h2 class="text-4xl font-extrabold leading-tight tracking-tight">{{ $headline }}</h2>
                <p class="mt-4 text-base text-white/80">{{ $tagline }}</p>
            </div>

            <p class="text-xs text-white/50">&copy; {{ date('Y') }} {{ $name }}. All rights reserved.</p>
        </div>

        {{-- Right form panel --}}
        <div class="flex w-full flex-col justify-center px-6 py-12 sm:px-12 lg:w-1/2">
            <div class="mx-auto w-full max-w-sm">
                {{-- Mobile logo --}}
                <div class="mb-8 flex items-center gap-2.5 lg:hidden">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $name }}" class="h-10 w-auto max-h-10 object-contain">
                    @else
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl text-base font-extrabold text-white" style="background-color: {{ $primary }}">{{ strtoupper(substr($name, 0, 1)) }}</div>
                    @endif
                    <span class="text-lg font-bold text-slate-900">{{ $name }}</span>
                </div>

                {{-- --brand is consumed by the form's button/links --}}
                <div style="--brand: {{ $primary }};">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </div>
</body>
</html>
