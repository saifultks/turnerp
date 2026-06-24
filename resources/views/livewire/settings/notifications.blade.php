<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Notification preferences</p></div>
    <x-settings-nav active="notifications" />

    <form wire:submit="save" class="max-w-2xl rounded-2xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-5 py-3">Event</th><th class="px-5 py-3 text-center">Email</th><th class="px-5 py-3 text-center">SMS</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @php $events = [['New Order Received', 'new_order_email', 'new_order_sms'],['Low Stock Alert', 'low_stock_email', 'low_stock_sms'],['Delivery Update', 'delivery_email', 'delivery_sms']]; @endphp
                @foreach ($events as [$label, $em, $sm])
                    <tr>
                        <td class="px-5 py-3 font-medium text-slate-700">{{ $label }}</td>
                        <td class="px-5 py-3 text-center"><input type="checkbox" wire:model="{{ $em }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"></td>
                        <td class="px-5 py-3 text-center"><input type="checkbox" wire:model="{{ $sm }}" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="border-t border-slate-100 p-5"><button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Preferences</button></div>
    </form>
</div>
