<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Install · DTEX Commerce ERP</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-slate-100 text-slate-800 antialiased">
    <div class="mx-auto max-w-2xl px-4 py-10">
        <div class="mb-6 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-blue-600 text-lg font-extrabold text-white">D</div>
            <h1 class="mt-3 text-xl font-bold text-slate-900">DTEX Commerce ERP</h1>
            <p class="text-sm text-slate-500">Installation Wizard</p>
        </div>
        {{ $slot }}
        <p class="mt-6 text-center text-xs text-slate-400">Turn360 Ltd. &mdash; Dev: Saiful Islam Sahin &middot; 01731857381</p>
    </div>
    @livewireScripts
</body>
</html>
