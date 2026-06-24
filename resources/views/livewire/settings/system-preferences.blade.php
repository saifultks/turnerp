<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">System preferences</p></div>
    <x-settings-nav active="system-preferences" />

    <form wire:submit="save" class="max-w-2xl space-y-4 rounded-2xl bg-white p-5 ring-1 ring-slate-200">
        @php $toggles = [
            ['low_stock_alerts', 'Low Stock Alerts', 'Get notified when stock is low'],
            ['auto_order_status', 'Auto Order Status Update', 'Automatically update order status'],
            ['email_notifications', 'Email Notifications', 'Receive email notifications'],
            ['whatsapp_notifications', 'WhatsApp Notifications', 'Receive WhatsApp notifications'],
            ['two_factor', 'Two-Factor Authentication', 'Add extra security to your account'],
        ]; @endphp
        @foreach ($toggles as [$key, $label, $desc])
            <div class="flex items-center justify-between border-b border-slate-100 pb-4 last:border-0">
                <div><div class="text-sm font-medium text-slate-700">{{ $label }}</div><div class="text-xs text-slate-400">{{ $desc }}</div></div>
                <label class="relative inline-flex cursor-pointer items-center">
                    <input type="checkbox" wire:model="{{ $key }}" class="peer sr-only">
                    <div class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-blue-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></div>
                </label>
            </div>
        @endforeach
        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Preferences</button>
    </form>
</div>
