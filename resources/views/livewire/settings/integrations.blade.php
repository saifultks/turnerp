@php
    $statusBadge = [
        'connected' => ['Connected', 'bg-green-100 text-green-700'],
        'error' => ['Error', 'bg-red-100 text-red-700'],
        'not_connected' => ['Not connected', 'bg-slate-100 text-slate-500'],
    ];
@endphp
<div class="mx-auto max-w-4xl">
    <div class="mb-1"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Integrate couriers, websites &amp; expose your API</p></div>
    <x-settings-nav active="integrations" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    @if (session('error'))<div class="mb-4 rounded-md bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>@endif

    @foreach ($categories as $cat => $catLabel)
        <div class="mb-6 rounded-xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">{{ $catLabel }}</h2>
            <p class="text-xs text-slate-500">Connect {{ strtolower($catLabel) }} — pick a provider to add credentials. Use “Custom” for anything else.</p>

            {{-- Provider buttons --}}
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($registry[$cat] as $slug => $def)
                    <button wire:click="connect('{{ $cat }}', '{{ $slug }}')" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-600 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>{{ $def['label'] }}
                    </button>
                @endforeach
            </div>

            @if ($cat === 'messaging')
                <div class="mt-3 flex flex-wrap items-center gap-2 rounded-lg bg-slate-50 px-3 py-2">
                    <span class="text-xs font-medium text-slate-500">Test recipient</span>
                    <input type="text" wire:model="testRecipient" placeholder="email or phone (defaults to you)" class="w-72 rounded-md border-slate-300 py-1 text-sm">
                    <span class="text-xs text-slate-400">— used by the “Test” button to send a live test.</span>
                </div>
            @endif

            {{-- Existing connections --}}
            <div class="mt-4 divide-y divide-slate-100">
                @forelse (($connections[$cat] ?? collect()) as $c)
                    @php $sb = $statusBadge[$c->status] ?? $statusBadge['not_connected']; @endphp
                    <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-slate-800">{{ $c->name }}</span>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">{{ $c->providerLabel() }}</span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $sb[1] }}">{{ $sb[0] }}</span>
                                @if (! $c->is_active)<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[10px] font-medium text-amber-700">Disabled</span>@endif
                            </div>
                            <div class="mt-0.5 text-xs text-slate-400">
                                {{ $c->base_url ?? '—' }}
                                @if ($c->courier) · linked to courier <strong>{{ $c->courier->name }}</strong>@endif
                                @if ($c->last_synced_at) · synced {{ $c->last_synced_at->diffForHumans() }}@endif
                            </div>
                        </div>
                        <div class="flex items-center gap-2 text-xs font-medium">
                            <button wire:click="test({{ $c->id }})" class="rounded bg-blue-50 px-2 py-1 text-blue-700 hover:bg-blue-100">Test</button>
                            @if ($cat === 'website')<button wire:click="sync({{ $c->id }})" class="rounded bg-green-50 px-2 py-1 text-green-700 hover:bg-green-100">Sync</button>@endif
                            <button wire:click="toggle({{ $c->id }})" class="text-slate-500 hover:text-slate-800">{{ $c->is_active ? 'Disable' : 'Enable' }}</button>
                            <button wire:click="edit({{ $c->id }})" class="text-slate-600 hover:text-slate-900">Edit</button>
                            <button wire:click="delete({{ $c->id }})" wire:confirm="Remove this integration?" class="text-red-600 hover:text-red-800">Delete</button>
                        </div>
                    </div>
                @empty
                    <p class="py-4 text-center text-sm text-slate-400">No {{ strtolower($catLabel) }} connected yet.</p>
                @endforelse
            </div>
        </div>
    @endforeach

    {{-- API keys (inbound) --}}
    <div class="rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <h2 class="text-base font-semibold text-slate-800">API Keys (Inbound)</h2>
        <p class="text-xs text-slate-500">Let your website push orders in. Send header <code class="rounded bg-slate-100 px-1">X-API-Key: &lt;token&gt;</code> to <code class="rounded bg-slate-100 px-1">/api/v1/orders</code>, <code class="rounded bg-slate-100 px-1">/api/v1/products</code>, <code class="rounded bg-slate-100 px-1">/api/v1/ping</code>.</p>

        @if ($newToken)<div class="mt-3 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">New token (copy now): <code class="font-mono break-all">{{ $newToken }}</code></div>@endif

        <form wire:submit="generateKey" class="mt-3 flex gap-2">
            <input type="text" wire:model="keyName" placeholder="Key name (e.g. Shopify store)" class="flex-1 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-900">Generate</button>
        </form>
        @error('keyName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror

        <div class="mt-4 divide-y divide-slate-100">
            @forelse ($apiKeys as $k)
                <div class="flex items-center justify-between py-3 text-sm">
                    <div><div class="font-medium text-slate-800">{{ $k->name }} @if(!$k->is_active)<span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-[10px] text-red-600">Revoked</span>@endif</div><div class="font-mono text-xs text-slate-400">dtex_••••{{ substr($k->token, -4) }} · {{ $k->last_used_at ? 'used '.$k->last_used_at->diffForHumans() : 'never used' }}</div></div>
                    @if ($k->is_active)<button wire:click="revokeKey({{ $k->id }})" wire:confirm="Revoke this key?" class="text-xs font-medium text-red-600 hover:text-red-800">Revoke</button>@endif
                </div>
            @empty<p class="py-4 text-center text-sm text-slate-400">No API keys yet.</p>@endforelse
        </div>
    </div>

    {{-- Connect / edit modal --}}
    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Connect' }} {{ \App\Support\IntegrationProviders::label($category, $provider) }}</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Connection name</label>
                        <input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    @if ($category === 'courier')
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Link to courier</label>
                            <select wire:model="courier_id" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                                <option value="">— optional: auto-dispatch shipments —</option>
                                @foreach ($couriers as $cr)<option value="{{ $cr->id }}">{{ $cr->name }}</option>@endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-400">Shipments created with this courier will be pushed to its API.</p>
                        </div>
                    @endif

                    @foreach ($modalFields as $key => $def)
                        <div>
                            <label class="block text-sm font-medium text-slate-700">{{ $def['label'] }} @if($def['required'])<span class="text-red-600">*</span>@endif</label>
                            <input type="{{ $def['type'] === 'password' ? 'password' : 'text' }}" wire:model="creds.{{ $key }}" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            @if (!empty($def['hint']))<p class="mt-1 text-xs text-slate-400">{{ $def['hint'] }}</p>@endif
                            @error("creds.{$key}")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"> Active</label>

                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
