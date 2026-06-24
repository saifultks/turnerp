@php
    $steps = ['Welcome', 'Requirements', 'Database', 'Admin', 'Company', 'Finish'];
@endphp
<div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
    {{-- Step indicator --}}
    <div class="mb-6 flex items-center justify-between">
        @foreach ($steps as $i => $label)
            @php $n = $i + 1; @endphp
            <div class="flex flex-1 items-center {{ $i < count($steps) - 1 ? '' : 'flex-none' }}">
                <div class="flex h-7 w-7 items-center justify-center rounded-full text-xs font-bold {{ $step >= $n ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-400' }}">{{ $n }}</div>
                @if ($i < count($steps) - 1)<div class="mx-1 h-0.5 flex-1 {{ $step > $n ? 'bg-blue-600' : 'bg-slate-100' }}"></div>@endif
            </div>
        @endforeach
    </div>

    {{-- Step 1: Welcome --}}
    @if ($step === 1)
        <h2 class="text-lg font-semibold text-slate-800">Welcome 👋</h2>
        <p class="mt-2 text-sm text-slate-600">This wizard will set up DTEX Commerce ERP — check server requirements, configure your database, and create your admin account and company.</p>
        <div class="mt-6 flex justify-end"><button wire:click="next" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Get Started</button></div>
    @endif

    {{-- Step 2: Requirements --}}
    @if ($step === 2)
        <h2 class="text-lg font-semibold text-slate-800">Server Requirements</h2>
        <div class="mt-4 space-y-1.5">
            @foreach ($requirements as $name => $ok)
                <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2 text-sm">
                    <span class="text-slate-700">{{ $name }}</span>
                    @if ($ok)<span class="font-medium text-green-600">✓ OK</span>@else<span class="font-medium text-red-600">✗ Missing</span>@endif
                </div>
            @endforeach
        </div>
        <div class="mt-6 flex justify-between"><button wire:click="back" class="text-sm text-slate-500">← Back</button><button wire:click="next" @disabled(in_array(false, $requirements, true)) class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-40">Continue</button></div>
    @endif

    {{-- Step 3: Database --}}
    @if ($step === 3)
        <h2 class="text-lg font-semibold text-slate-800">Database Setup</h2>
        @if ($dbError)<div class="mt-3 rounded-md bg-red-50 p-3 text-sm text-red-700">{{ $dbError }}</div>@endif
        <div class="mt-4 grid grid-cols-2 gap-3">
            <div><label class="block text-sm font-medium text-slate-700">Host</label><input type="text" wire:model="dbHost" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('dbHost')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium text-slate-700">Port</label><input type="text" wire:model="dbPort" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
            <div class="col-span-2"><label class="block text-sm font-medium text-slate-700">Database name</label><input type="text" wire:model="dbName" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('dbName')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium text-slate-700">Username</label><input type="text" wire:model="dbUser" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
            <div><label class="block text-sm font-medium text-slate-700">Password</label><input type="password" wire:model="dbPass" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
        </div>
        <div class="mt-6 flex justify-between"><button wire:click="back" class="text-sm text-slate-500">← Back</button><button wire:click="testAndSaveDatabase" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Test &amp; Continue</button></div>
    @endif

    {{-- Step 4: Admin --}}
    @if ($step === 4)
        <h2 class="text-lg font-semibold text-slate-800">Admin Account</h2>
        <div class="mt-4 space-y-3">
            <div><label class="block text-sm font-medium text-slate-700">Full name</label><input type="text" wire:model="adminName" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('adminName')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium text-slate-700">Email</label><input type="email" wire:model="adminEmail" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('adminEmail')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium text-slate-700">Password</label><input type="password" wire:model="adminPassword" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('adminPassword')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
        </div>
        <div class="mt-6 flex justify-between"><button wire:click="back" class="text-sm text-slate-500">← Back</button><button wire:click="saveAdmin" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Continue</button></div>
    @endif

    {{-- Step 5: Company --}}
    @if ($step === 5)
        <h2 class="text-lg font-semibold text-slate-800">Company Setup</h2>
        <div class="mt-4 space-y-3">
            <div><label class="block text-sm font-medium text-slate-700">Company name</label><input type="text" wire:model="companyName" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('companyName')<p class="text-xs text-red-600">{{ $message }}</p>@enderror</div>
            <div><label class="block text-sm font-medium text-slate-700">Company email</label><input type="email" wire:model="companyEmail" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
        </div>
        <div class="mt-6 flex justify-between">
            <button wire:click="back" class="text-sm text-slate-500">← Back</button>
            <button wire:click="install" wire:loading.attr="disabled" class="rounded-lg bg-green-600 px-5 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:opacity-50">
                <span wire:loading.remove wire:target="install">Install Now</span><span wire:loading wire:target="install">Installing…</span>
            </button>
        </div>
    @endif

    {{-- Step 6: Finish --}}
    @if ($step === 6)
        <div class="py-6 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-green-100 text-2xl text-green-600">✓</div>
            <h2 class="mt-4 text-lg font-semibold text-slate-800">Installation Complete!</h2>
            <p class="mt-2 text-sm text-slate-600">Your ERP is ready. The installer is now locked.</p>
            <a href="{{ route('login') }}" class="mt-6 inline-block rounded-lg bg-blue-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">Go to Login</a>
        </div>
    @endif
</div>
