@php
    // Reusable card header + toggle markup are inlined below.
    $tk = $currency === 'BDT' ? '৳' : $currency.' ';
@endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Manage your system settings and preferences</p></div>
        <a href="{{ route('settings.integrations') }}" wire:navigate class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>Activity Log</a>
    </div>

    <x-settings-nav active="general" />

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-4">
        {{-- Column 1: Company Information + Logo & Branding --}}
        <div class="space-y-5">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-100 text-blue-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h.01M9 13h.01M9 17h.01M15 9h.01M15 13h.01"/></svg></span><div><div class="text-sm font-semibold text-slate-800">Company Information</div><div class="text-xs text-slate-400">Update your company details and branding.</div></div></div>
                <form wire:submit="saveCompany" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Company Name</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-xs font-medium text-slate-500">Company Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <div><label class="block text-xs font-medium text-slate-500">Phone Number</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <div><label class="block text-xs font-medium text-slate-500">Website</label><input type="text" wire:model="website" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <div><label class="block text-xs font-medium text-slate-500">Address</label><textarea wire:model="address" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                    <button type="submit" class="w-full rounded-lg border border-blue-200 bg-blue-50 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-100">Update Information</button>
                </form>
            </div>

            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-100 text-rose-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span><div><div class="text-sm font-semibold text-slate-800">Logo &amp; Branding</div><div class="text-xs text-slate-400">Upload your logo and configure brand identity.</div></div></div>
                <form wire:submit="saveBranding" class="mt-4 space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="flex h-16 w-28 items-center justify-center rounded-lg border border-slate-200 bg-slate-50">
                            @if ($logo)<img src="{{ $logo->temporaryUrl() }}" class="max-h-14 object-contain">
                            @elseif ($company->logo_path)<img src="{{ \Illuminate\Support\Facades\Storage::url($company->logo_path) }}" class="max-h-14 object-contain">
                            @else<span class="text-xs font-bold text-slate-400">{{ strtoupper(substr($company->name, 0, 5)) }}</span>@endif
                        </div>
                        <label class="cursor-pointer rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-50"><svg class="mr-1 inline h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M12 12V4m0 0L8 8m4-4l4 4"/></svg>Upload Logo<input type="file" wire:model="logo" accept="image/*" class="hidden"></label>
                    </div>
                    @error('logo')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <div class="flex items-center justify-between"><label class="text-sm text-slate-600">Primary Color</label><div class="flex items-center gap-2"><input type="color" wire:model="primary_color" class="h-7 w-9 cursor-pointer rounded border-slate-200"><input type="text" wire:model="primary_color" class="w-24 rounded-lg border-slate-300 text-xs"></div></div>
                    <div class="flex items-center justify-between"><label class="text-sm text-slate-600">Secondary Color</label><div class="flex items-center gap-2"><input type="color" wire:model="secondary_color" class="h-7 w-9 cursor-pointer rounded border-slate-200"><input type="text" wire:model="secondary_color" class="w-24 rounded-lg border-slate-300 text-xs"></div></div>
                    <button type="submit" class="w-full rounded-lg border border-blue-200 bg-blue-50 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-100">Save Branding</button>
                </form>
            </div>
        </div>

        {{-- Column 2: Business Settings + Default Settings --}}
        <div class="space-y-5">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-green-100 text-green-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5 5 0 006 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5 5 0 006 0m-6-9l6-2m-6 2v13m0-13L9 5"/></svg></span><div><div class="text-sm font-semibold text-slate-800">Business Settings</div><div class="text-xs text-slate-400">Configure your business preferences.</div></div></div>
                <form wire:submit="saveBusiness" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Currency</label><select wire:model="currency" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="BDT">BDT (৳) - Bangladeshi Taka</option><option value="USD">USD ($) - US Dollar</option><option value="INR">INR (₹) - Indian Rupee</option><option value="EUR">EUR (€) - Euro</option></select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Date Format</label><select wire:model="date_format" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="MMM DD, YYYY">{{ now()->format('M d, Y') }} (MMM DD, YYYY)</option><option value="DD/MM/YYYY">{{ now()->format('d/m/Y') }} (DD/MM/YYYY)</option><option value="YYYY-MM-DD">{{ now()->format('Y-m-d') }} (YYYY-MM-DD)</option></select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Time Zone</label><select wire:model="time_zone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="Asia/Dhaka">(GMT+6) Asia/Dhaka</option><option value="Asia/Kolkata">(GMT+5:30) Asia/Kolkata</option><option value="UTC">(GMT+0) UTC</option></select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Fiscal Year Start</label><select wire:model="fiscal_year_start" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach (['January','April','July','October'] as $m)<option value="{{ $m }}">{{ $m }}</option>@endforeach</select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Default Language</label><select wire:model="language" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="English">English</option><option value="Bangla">Bangla</option></select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Inventory Mode</label><select wire:model="inventory_mode" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($inventoryModes as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select><p class="mt-1 text-[11px] text-slate-400">Clothing = size-wise stock grid · General = simple per-product stock.</p></div>
                    <button type="submit" class="w-full rounded-lg border border-blue-200 bg-blue-50 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-100">Save Changes</button>
                </form>
            </div>

            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-100 text-cyan-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg></span><div><div class="text-sm font-semibold text-slate-800">Default Settings</div><div class="text-xs text-slate-400">Set default values for system operations.</div></div></div>
                <form wire:submit="saveDefaults" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Default Warehouse</label><select wire:model="default_warehouse_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="">— None —</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Default Payment Method</label><select wire:model="default_payment_method" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($payMethods as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Default Courier Service</label><select wire:model="default_courier" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="">— None —</option>@foreach ($couriers as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></div>
                    <div><label class="block text-xs font-medium text-slate-500">Default Order Status</label><select wire:model="default_order_status" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($orderStatuses as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                    <button type="submit" class="w-full rounded-lg border border-blue-200 bg-blue-50 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-100">Save Defaults</button>
                </form>
            </div>
        </div>

        {{-- Column 3: System Preferences + Data Management --}}
        <div class="space-y-5">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-100 text-amber-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065zM15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg></span><div><div class="text-sm font-semibold text-slate-800">System Preferences</div><div class="text-xs text-slate-400">Manage general system preferences.</div></div></div>
                <form wire:submit="savePreferences" class="mt-4 space-y-4">
                    @php $toggles = [
                        ['low_stock_alerts', 'Low Stock Alerts', 'Get notified when stock is low'],
                        ['auto_order_status', 'Auto Order Status Update', 'Automatically update order status'],
                        ['email_notifications', 'Email Notifications', 'Receive email notifications'],
                        ['whatsapp_notifications', 'WhatsApp Notifications', 'Receive WhatsApp notifications'],
                        ['two_factor', 'Two-Factor Authentication', 'Add extra security to your account'],
                    ]; @endphp
                    @foreach ($toggles as [$key, $label, $desc])
                        <div class="flex items-center justify-between">
                            <div><div class="text-sm font-medium text-slate-700">{{ $label }}</div><div class="text-xs text-slate-400">{{ $desc }}</div></div>
                            <label class="relative inline-flex cursor-pointer items-center">
                                <input type="checkbox" wire:model="{{ $key }}" class="peer sr-only">
                                <div class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-blue-600 after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></div>
                            </label>
                        </div>
                    @endforeach
                    <button type="submit" class="w-full rounded-lg border border-blue-200 bg-blue-50 py-2 text-sm font-semibold text-blue-600 hover:bg-blue-100">Save Preferences</button>
                </form>
            </div>

            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-center gap-3"><span class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-100 text-violet-600"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2 1.5 3 4 3h8c2.5 0 4-1 4-3V7M4 7c0-2 1.5-3 4-3h8c2.5 0 4 1 4 3M4 7h16"/></svg></span><div><div class="text-sm font-semibold text-slate-800">Data Management</div><div class="text-xs text-slate-400">Import, export or reset your system data.</div></div></div>
                <div class="mt-4 space-y-2">
                    <a href="{{ route('products.index') }}" wire:navigate class="flex items-center justify-between rounded-lg border border-slate-200 p-3 text-left hover:bg-slate-50"><div><div class="text-sm font-medium text-slate-700">Import Data</div><div class="text-xs text-slate-400">Import products, customers or other data</div></div><svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></a>
                    <button wire:click="exportData" class="flex w-full items-center justify-between rounded-lg border border-slate-200 p-3 text-left hover:bg-slate-50"><div><div class="text-sm font-medium text-slate-700">Export Data</div><div class="text-xs text-slate-400">Export your data in CSV or Excel format</div></div><svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></button>
                    <a href="{{ route('settings.backup') }}" wire:navigate class="flex items-center justify-between rounded-lg border border-slate-200 p-3 text-left hover:bg-slate-50"><div><div class="text-sm font-medium text-slate-700">System Backup</div><div class="text-xs text-slate-400">Download a backup of your system data</div></div><svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></a>
                    <button wire:click="clearCache" class="flex w-full items-center justify-between rounded-lg border border-slate-200 p-3 text-left hover:bg-slate-50"><div><div class="text-sm font-medium text-slate-700">Clear Cache</div><div class="text-xs text-slate-400">Clear system cache to improve performance</div></div><svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg></button>
                    <button wire:click="resetSystemData" wire:confirm="Reset all transactional data? This cannot be undone." class="w-full rounded-lg border border-red-200 bg-red-50 p-3 text-center"><div class="text-sm font-semibold text-red-600">⚠ Reset System Data</div><div class="text-xs text-red-400">This action cannot be undone</div></button>
                </div>
            </div>
        </div>

        {{-- Column 4: Quick Links + System Information + Danger Zone --}}
        <div class="space-y-5">
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Quick Links</h2>
                <div class="mt-3 space-y-1">
                    @php $ql = [
                        ['Users & Roles', 'Manage users and their permissions', 'settings.users', 'M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0'],
                        ['Payment Methods', 'Configure payment gateways', 'settings.payment-methods', 'M3 10h18M7 15h2m-4 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z'],
                        ['Invoice', 'Logo, title & footer on invoices', 'settings.invoice', 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['Email Templates', 'Manage email templates', 'settings.email-templates', 'M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z'],
                        ['Notifications', 'Configure notification preferences', 'settings.notifications', 'M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9'],
                        ['Integrations', 'Manage third-party integrations', 'settings.integrations', 'M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z'],
                    ]; @endphp
                    @foreach ($ql as [$label, $desc, $route, $icon])
                        @if (Route::has($route))
                            <a href="{{ route($route) }}" wire:navigate class="flex items-center gap-3 rounded-lg p-2 hover:bg-slate-50">
                                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-slate-100 text-slate-500"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg></span>
                                <div><div class="text-sm font-medium text-slate-700">{{ $label }}</div><div class="text-[11px] text-slate-400">{{ $desc }}</div></div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>

            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">System Information</h2>
                <div class="mt-3 space-y-2.5 text-sm">
                    <div class="flex justify-between"><span class="text-slate-500">Current Version</span><span class="font-semibold text-slate-700">{{ $info['version'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Environment</span><span class="rounded bg-green-100 px-1.5 py-0.5 text-xs font-semibold text-green-700">{{ $info['environment'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Database</span><span class="font-medium text-slate-700">{{ $info['database'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Server</span><span class="font-medium text-slate-700">{{ $info['server'] }}</span></div>
                    <div class="flex justify-between"><span class="text-slate-500">Last Backup</span><span class="font-medium text-slate-700">{{ $info['last_backup'] }}</span></div>
                    <div>
                        <div class="flex justify-between"><span class="text-slate-500">Storage Used</span><span class="font-medium text-slate-700">{{ $info['storage_used'] }}</span></div>
                        <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-blue-600" style="width: {{ min($info['storage_pct'], 100) }}%"></div></div>
                        <div class="mt-0.5 text-right text-[11px] font-medium text-green-600">{{ $info['storage_pct'] }}%</div>
                    </div>
                </div>
            </div>

            <div class="rounded-2xl bg-white p-5 ring-1 ring-red-200">
                <h2 class="text-base font-semibold text-red-600">Danger Zone</h2>
                <p class="mt-1 text-xs text-slate-500">Perform dangerous operations</p>
                <button wire:click="deleteAllData" wire:confirm="Permanently delete all transactional & contact data? This cannot be undone." class="mt-3 flex w-full items-center justify-between rounded-lg border border-red-200 p-3 text-left hover:bg-red-50">
                    <div><div class="text-sm font-semibold text-red-600">🗑 Delete All Data</div><div class="text-xs text-red-400">Permanently delete all system data</div></div>
                    <svg class="h-4 w-4 text-red-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>
    </div>
</div>
