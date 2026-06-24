<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Marketing</h1><p class="text-sm text-slate-500">Automated campaign triggers</p></div>
        @can('marketing.manage')<button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>New Automation</button>@endcan
    </div>
    <x-marketing-nav active="automations" />

    <div class="space-y-3">
        @forelse ($automations as $a)
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white p-4 ring-1 ring-slate-200">
                <div class="flex items-center gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg {{ $a->is_active ? 'bg-green-500' : 'bg-slate-300' }} text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg></span>
                    <div>
                        <div class="text-sm font-semibold text-slate-800">{{ $a->name }}</div>
                        <div class="text-xs text-slate-400">Trigger: {{ $a->triggerLabel() }} · <span class="font-medium">{{ $a->channel->label() }}</span>{{ $a->description ? ' · '.$a->description : '' }}</div>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $a->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $a->is_active ? 'Active' : 'Paused' }}</span>
                    @can('marketing.manage')
                        <button wire:click="toggle({{ $a->id }})" class="text-xs font-semibold text-slate-600 hover:text-slate-800">{{ $a->is_active ? 'Pause' : 'Activate' }}</button>
                        <button wire:click="edit({{ $a->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button>
                        <button wire:click="delete({{ $a->id }})" wire:confirm="Delete this automation?" class="text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                    @endcan
                </div>
            </div>
        @empty
            <div class="rounded-2xl bg-white py-16 text-center text-slate-400 ring-1 ring-slate-200">No automations configured. Set up triggers like welcome emails or win-back campaigns.</div>
        @endforelse
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Automation</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-sm font-medium text-slate-700">Trigger</label><select wire:model="trigger" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($triggers as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                        <div><label class="block text-sm font-medium text-slate-700">Channel</label><select wire:model="channel" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($channels as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                    </div>
                    <div><label class="block text-sm font-medium text-slate-700">Description</label><textarea wire:model="description" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300">Active</label>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
