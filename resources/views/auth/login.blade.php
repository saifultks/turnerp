<x-layouts.guest>
    <h1 class="text-2xl font-bold tracking-tight text-slate-900">Login</h1>
    <p class="mt-1 text-sm text-slate-500">Enter your details below to continue.</p>

    @if (session('status'))
        <div class="mt-5 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="mt-5 rounded-md bg-red-50 p-3 text-sm text-red-700">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   placeholder="you@example.com"
                   class="mt-1 block w-full rounded-lg border-slate-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-[var(--brand)] focus:ring-[var(--brand)]">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   placeholder="••••••••"
                   class="mt-1 block w-full rounded-lg border-slate-300 px-3.5 py-2.5 text-sm shadow-sm focus:border-[var(--brand)] focus:ring-[var(--brand)]">
        </div>

        <div class="flex items-center justify-between">
            <label class="flex items-center text-sm text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-[var(--brand)] focus:ring-[var(--brand)]">
                <span class="ml-2">Remember me</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium hover:underline" style="color: var(--brand)">Forgot password?</a>
            @endif
        </div>

        <button type="submit"
                class="flex w-full justify-center rounded-lg px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-offset-2"
                style="background-color: var(--brand);">
            Sign in
        </button>
    </form>
</x-layouts.guest>
