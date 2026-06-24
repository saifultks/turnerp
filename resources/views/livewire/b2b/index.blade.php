<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">B2B Clients</h1><p class="text-sm text-slate-500">Wholesale client directory &amp; analytics</p></div>
    <x-b2b-nav active="clients" />

    @if (session('saved'))
        <div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif

    {{-- Analytics --}}
    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ($analytics as $a)
            <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200">
                <div class="text-xs font-medium text-slate-500">{{ $a['label'] }}</div>
                <div class="mt-1 text-2xl font-bold tabular-nums {{ $a['tone'] }}">{{ $a['count'] }}</div>
            </div>
        @endforeach
    </div>

    {{-- Reorder opportunities --}}
    <div class="mb-5 rounded-xl bg-gradient-to-r from-blue-50 to-indigo-50 p-4 ring-1 ring-blue-100">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-800">Reorder Opportunities</h3>
                <p class="text-xs text-slate-500">Clients who haven't ordered recently — prime for a follow-up.</p>
            </div>
            <div class="flex gap-3">
                <div class="rounded-lg bg-white px-4 py-2 text-center ring-1 ring-slate-200"><div class="text-lg font-bold text-amber-600">{{ $reorder['30'] }}</div><div class="text-[11px] text-slate-500">30+ days</div></div>
                <div class="rounded-lg bg-white px-4 py-2 text-center ring-1 ring-slate-200"><div class="text-lg font-bold text-orange-600">{{ $reorder['60'] }}</div><div class="text-[11px] text-slate-500">60+ days</div></div>
                <div class="rounded-lg bg-white px-4 py-2 text-center ring-1 ring-slate-200"><div class="text-lg font-bold text-rose-600">{{ $reorder['90'] }}</div><div class="text-[11px] text-slate-500">90+ days</div></div>
            </div>
        </div>
    </div>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-1 flex-wrap items-center gap-2">
            <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search company, contact, phone…"
                   class="w-72 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
            <select wire:model.live="type" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All types</option>
                @foreach ($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            <select wire:model.live="category" class="rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All categories</option>
                @foreach ($categories as $cat)<option value="{{ $cat }}">{{ $cat }}</option>@endforeach
            </select>
        </div>
        @can('b2b.manage')
            <div class="flex gap-2">
                <button wire:click="openImport" class="rounded-md border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Import List</button>
                <button wire:click="create" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">New Client</button>
            </div>
        @endcan
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Company</th>
                    <th class="px-4 py-3">Type</th>
                    <th class="px-4 py-3">Category</th>
                    <th class="px-4 py-3">Salesperson</th>
                    <th class="px-4 py-3 text-right">Orders</th>
                    <th class="px-4 py-3 text-right">Purchase</th>
                    <th class="px-4 py-3">Last Order</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($clients as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $c->company_name }}</div>
                            <div class="text-xs text-slate-400">{{ $c->contact_person }} {{ $c->phone ? '· '.$c->phone : '' }}</div>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->client_type->label() }}</td>
                        <td class="px-4 py-3">@if($c->category)<span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-medium text-indigo-700">{{ $c->category }}</span>@else<span class="text-slate-400">—</span>@endif</td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->assignee?->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ $c->orders_count }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) ($c->total_purchase ?? 0), 0) }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ $c->last_order_at ? \Illuminate\Support\Carbon::parse($c->last_order_at)->format('d M Y') : 'Never' }}</td>
                        <td class="px-4 py-3 text-right">@can('b2b.manage')<button wire:click="edit({{ $c->id }})" class="text-xs font-medium text-blue-600 hover:text-blue-800">Edit</button>@endcan</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-4 py-12 text-center text-slate-400">No B2B clients yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $clients->links() }}</div>

    @if ($showModal)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} B2B Client</h3>
                <form wire:submit="save" class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700">Company name *</label>
                        <input type="text" wire:model="company_name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('company_name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Contact person</label>
                        <input type="text" wire:model="contact_person" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Phone</label>
                        <input type="text" wire:model="phone" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Email</label>
                        <input type="email" wire:model="email" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('email') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Client type</label>
                        <select wire:model="client_type" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            @foreach ($types as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Category</label>
                        <input type="text" list="b2bCats" wire:model="clientCategory" placeholder="e.g. VIP, Dhaka, Old List" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        <datalist id="b2bCats">@foreach ($categories as $cat)<option value="{{ $cat }}">@endforeach</datalist>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700">Address</label>
                        <input type="text" wire:model="address" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Assigned salesperson</label>
                        <select wire:model="assigned_to" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                            <option value="">Unassigned</option>
                            @foreach ($salespeople as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-sm font-medium text-slate-700">Notes</label>
                        <textarea wire:model="notes" rows="2" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea>
                    </div>
                    <div class="sm:col-span-2 flex justify-end gap-2">
                        <button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($showImport)
        <div class="fixed inset-0 z-40 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Import Client List</h3>
                <p class="mt-1 text-sm text-slate-500">CSV columns: <code class="text-xs">company_name, contact_person, phone, email, address, client_type, category</code>. Set a category below to tag the whole list.</p>
                <form wire:submit="import" class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Category for this list</label>
                        <input type="text" wire:model="importCategory" placeholder="e.g. Old Clients 2024, Wholesale-North" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        <p class="mt-1 text-xs text-slate-400">Leave blank to use each row's own category (or "Imported").</p>
                    </div>
                    <div>
                        <input type="file" wire:model="importFile" accept=".csv,text/csv" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                        <div wire:loading wire:target="importFile" class="mt-1 text-xs text-slate-500">Uploading…</div>
                        @error('importFile')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" wire:click="$set('showImport', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button>
                        <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Import</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
