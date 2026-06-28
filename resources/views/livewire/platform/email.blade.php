<div>
    @if (session('platform'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('platform') }}</div>@endif
    @if (session('error'))<div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Platform Settings</h1><p class="text-sm text-slate-500">Outgoing email used for subscription reminders and notices.</p></div>
    <x-platform-settings-nav active="email" />

    <div class="grid max-w-4xl gap-6 lg:grid-cols-3">
        <form wire:submit="save" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200 lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-800">SMTP</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="block text-sm font-medium text-slate-700">Host</label><input type="text" wire:model="host" placeholder="smtp.mailgun.org" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('host')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-medium text-slate-700">Port</label><input type="text" wire:model="port" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                <div><label class="block text-sm font-medium text-slate-700">Encryption</label><select wire:model="encryption" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="tls">TLS</option><option value="ssl">SSL</option><option value="none">None</option></select></div>
                <div><label class="block text-sm font-medium text-slate-700">Username</label><input type="text" wire:model="username" autocomplete="off" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                <div><label class="block text-sm font-medium text-slate-700">Password</label><input type="password" wire:model="password" autocomplete="off" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
                <div><label class="block text-sm font-medium text-slate-700">From address</label><input type="email" wire:model="from_address" placeholder="noreply@yourdomain.com" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('from_address')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="block text-sm font-medium text-slate-700">From name</label><input type="text" wire:model="from_name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></div>
            </div>
            <div class="mt-5 border-t border-slate-100 pt-4"><button type="submit" class="rounded-lg bg-indigo-600 px-5 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Save</button></div>
        </form>

        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Send a test</h2>
            <p class="mt-1 text-sm text-slate-500">Saves first, then sends using these settings.</p>
            <div class="mt-3">
                <label class="block text-sm font-medium text-slate-700">To</label>
                <input type="email" wire:model="testTo" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                @error('testTo')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <button wire:click="sendTest" wire:loading.attr="disabled" wire:target="sendTest" class="mt-3 w-full rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 disabled:opacity-50">
                <span wire:loading.remove wire:target="sendTest">Send test email</span>
                <span wire:loading wire:target="sendTest">Sending…</span>
            </button>
        </div>
    </div>
</div>
