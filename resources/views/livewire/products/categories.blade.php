<div>
    <div class="mb-1 flex items-center justify-between">
        <div><h1 class="text-xl font-bold text-slate-900">Products</h1><p class="text-sm text-slate-500">Manage your all products, stock and pricing</p></div>
    </div>
    <x-products-nav active="categories" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4 flex items-center justify-between gap-3">
        <input type="search" wire:model.live.debounce.400ms="search" placeholder="Search categories…" class="w-64 rounded-md border-slate-300 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        @can('products.manage')<button wire:click="create" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">New Category</button>@endcan
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Name</th><th class="px-4 py-3 text-right">Products</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $c)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $c->name }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ $c->products_count }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('products.manage')
                                <button wire:click="edit({{ $c->id }})" class="text-xs font-medium text-blue-600 hover:text-blue-800">Edit</button>
                                <button wire:click="delete({{ $c->id }})" wire:confirm="Delete this category?" class="ml-2 text-xs font-medium text-red-600 hover:text-red-800">Delete</button>
                            @endcan
                        </td>
                    </tr>
                @empty<tr><td colspan="3" class="px-4 py-12 text-center text-slate-400">No categories yet.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $categories->links() }}</div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-sm rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'New' }} Category</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div><label class="block text-sm font-medium text-slate-700">Name</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="flex justify-end gap-2"><button type="button" wire:click="$set('showModal', false)" class="rounded-md px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
