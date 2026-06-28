<div>
    @if (session('platform'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('platform') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Platform Settings</h1><p class="text-sm text-slate-500">Enter the gateway credentials you use to collect subscription payments. Leave blank to keep a gateway disabled.</p></div>
    <x-platform-settings-nav active="payment" />

    <form wire:submit="save" class="space-y-5">
        @foreach ($schema as $gw => $cfg)
            @php
                $primary = array_key_first($cfg['fields']);
                $configured = filled($values[$gw][$primary] ?? null);
            @endphp
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="text-base font-semibold text-slate-800">{{ $cfg['label'] }}</h2>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $configured ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $configured ? 'Configured' : 'Not set' }}</span>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    @foreach ($cfg['fields'] as $field => $meta)
                        @php [$label, $type] = $meta; @endphp
                        <div class="{{ $type === 'textarea' ? 'sm:col-span-2' : '' }}">
                            <label class="block text-sm font-medium text-slate-700">{{ $label }}</label>
                            @if ($type === 'toggle')
                                <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                    <input type="checkbox" wire:model="values.{{ $gw }}.{{ $field }}" value="1" @checked(($values[$gw][$field] ?? '0') == '1') class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                    Use sandbox / test mode
                                </label>
                            @elseif ($type === 'textarea')
                                <textarea wire:model="values.{{ $gw }}.{{ $field }}" rows="3" class="mt-1 block w-full rounded-md border-slate-300 font-mono text-xs shadow-sm"></textarea>
                            @else
                                <input type="{{ $type }}" wire:model="values.{{ $gw }}.{{ $field }}" autocomplete="off" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Save All</button>
            <span class="text-xs text-slate-400">Saved keys take effect immediately for new payments.</span>
        </div>
    </form>
</div>
