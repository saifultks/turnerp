<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Payment methods &amp; gateways</p></div>
    <x-settings-nav active="payment-methods" />

    <form wire:submit="save" class="max-w-2xl rounded-2xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="text-base font-semibold text-slate-800">Enabled Payment Methods</h2>
        <p class="text-xs text-slate-400">Select which payment methods are available when creating orders.</p>
        <div class="mt-4 space-y-2">
            @foreach ($methods as $val => $label)
                <label class="flex items-center justify-between rounded-lg border border-slate-200 p-3 hover:bg-slate-50">
                    <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
                    <input type="checkbox" wire:model="enabled" value="{{ $val }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                </label>
            @endforeach
        </div>
        <div class="mt-4"><label class="block text-xs font-medium text-slate-500">Default Payment Method</label><select wire:model="default_payment_method" class="mt-1 block w-full max-w-xs rounded-lg border-slate-300 text-sm">@foreach ($methods as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
        <button type="submit" class="mt-5 rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Changes</button>
    </form>
</div>
