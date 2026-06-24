<div class="mx-auto max-w-3xl">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><a href="{{ route('returns.index') }}" wire:navigate class="text-sm text-blue-600 hover:text-blue-800">← Returns &amp; Exchange</a><h1 class="text-xl font-bold text-slate-900">Return Reasons</h1></div>
        @can('returns.manage')<button wire:click="create" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">New Reason</button>@endcan
    </div>

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Applies To</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($reasons as $r)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $r->name }}</td>
                        <td class="px-4 py-3 text-slate-600 capitalize">{{ $r->applies_to }}</td>
                        <td class="px-4 py-3">@if($r->is_active)<span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700">Active</span>@else<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">Inactive</span>@endif</td>
                        <td class="px-4 py-3 text-right">@can('returns.manage')<button wire:click="edit({{ $r->id }})" class="text-xs font-medium text-blue-600 hover:text-blue-800">Edit</button><button wire:click="delete({{ $r->id }})" wire:confirm="Delete reason?" class="ml-2 text-xs font-medium text-red-600 hover:text-red-800">Delete</button>@endcan</td>
                    </tr>
                @empty<tr><td colspan="4" class="px-4 py-12 text-center text-slate-400">No reasons yet. Add Size Issue, Defective, Wrong Item…</td></tr>@endforelse
            </tbody>
        </table>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Reason</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Reason</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-sm font-medium text-slate-700">Applies to</label><select wire:model="applies_to" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"><option value="both">Both</option><option value="return">Return</option><option value="exchange">Exchange</option></select></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500"> Active</label>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
