<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Subscription · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex h-full items-center justify-center bg-slate-100 p-4 text-slate-800 antialiased">
    <div class="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-sm ring-1 ring-slate-200">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01M5 19h14a2 2 0 001.84-2.75L13.74 4a2 2 0 00-3.48 0L3.16 16.25A2 2 0 005 19z"/></svg>
        </div>
        <h1 class="mt-4 text-lg font-bold text-slate-900">Subscription Required</h1>
        <p class="mt-2 text-sm text-slate-500">
            @if ($subscription && $subscription->status === 'cancelled')
                Your subscription has been cancelled.
            @elseif ($subscription && $subscription->ends_at)
                Your subscription expired on <b>{{ $subscription->ends_at->format('M j, Y') }}</b>.
            @else
                Your account doesn’t have an active subscription yet.
            @endif
            Please contact support to renew and restore access for <b>{{ $company?->name }}</b>.
        </p>
        <div class="mt-5 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
            <div class="font-semibold text-slate-700">Need help?</div>
            <div class="font-medium text-slate-600">Turn360 Ltd.</div>
            <div>📞 01731857381</div>
            <div class="mt-1 text-xs text-slate-400">Dev: Saiful Islam Sahin</div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <button type="submit" class="w-full rounded-lg border border-slate-200 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Log out</button>
        </form>
    </div>
</body>
</html>
