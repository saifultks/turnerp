<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Marketing</h1><p class="text-sm text-slate-500">Imported marketing contacts</p></div>
        @can('marketing.manage')
            <div class="flex gap-2">
                <button wire:click="$set('showImport', true)" class="rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Import CSV</button>
                <button wire:click="create" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Add Contact</button>
            </div>
        @endcan
    </div>
    <x-marketing-nav active="contacts" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4 flex flex-wrap items-center gap-2">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search name, phone, email…" class="w-64 rounded-lg border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        <div class="flex gap-1">
            <button wire:click="$set('typeFilter', '')" class="rounded-lg px-3 py-2 text-sm font-medium {{ $typeFilter === '' ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">All ({{ number_format($totals['all']) }})</button>
            <button wire:click="$set('typeFilter', 'b2c')" class="rounded-lg px-3 py-2 text-sm font-medium {{ $typeFilter === 'b2c' ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">B2C ({{ number_format($totals['b2c']) }})</button>
            <button wire:click="$set('typeFilter', 'b2b')" class="rounded-lg px-3 py-2 text-sm font-medium {{ $typeFilter === 'b2b' ? 'bg-blue-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">B2B ({{ number_format($totals['b2b']) }})</button>
        </div>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Phone</th><th class="px-4 py-3">Email</th><th class="px-4 py-3">Type</th><th class="px-4 py-3">Subscribed</th><th class="px-4 py-3">Tag</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($contacts as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $c->name ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->phone ?? '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $c->email ?? '—' }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $c->type === 'b2b' ? 'bg-violet-100 text-violet-700' : 'bg-green-100 text-green-700' }}">{{ strtoupper($c->type) }}</span></td>
                        <td class="px-4 py-3">@can('marketing.manage')<button wire:click="toggleSubscribed({{ $c->id }})" class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $c->subscribed ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $c->subscribed ? 'Subscribed' : 'Unsubscribed' }}</button>@else<span class="text-xs text-slate-500">{{ $c->subscribed ? 'Yes' : 'No' }}</span>@endcan</td>
                        <td class="px-4 py-3">@if($c->tag)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">{{ $c->tag }}</span>@endif</td>
                        <td class="px-4 py-3 text-right">@can('marketing.manage')<button wire:click="delete({{ $c->id }})" wire:confirm="Remove contact?" class="text-xs font-medium text-red-600 hover:text-red-800">Delete</button>@endcan</td>
                    </tr>
                @empty<tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">No contacts yet. Import a CSV (name, phone, email, tag).</td></tr>@endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $contacts->links() }}</div>
    </div>

    @if ($showImport)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Import Contacts</h3>
                <p class="mt-1 text-sm text-slate-500">CSV columns: <code class="text-xs">name, phone, email, tag</code></p>
                <form wire:submit="import" class="mt-4 space-y-4">
                    <input type="file" wire:model="importFile" accept=".csv,text/csv" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    @error('importFile')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showImport', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Import</button></div>
                </form>
            </div>
        </div>
    @endif

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Add Contact</h3>
                <form wire:submit="save" class="mt-4 space-y-3">
                    <input type="text" wire:model="name" placeholder="Name" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    <input type="text" wire:model="phone" placeholder="Phone" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    <input type="email" wire:model="email" placeholder="Email" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    <select wire:model="type" class="block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="b2c">B2C</option><option value="b2b">B2B</option></select>
                    <input type="text" wire:model="tag" placeholder="Tag" class="block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
