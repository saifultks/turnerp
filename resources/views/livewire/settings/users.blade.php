<div>
    @php
        $permLabel = fn ($p) => [
            'view' => 'View', 'create' => 'Create', 'update' => 'Edit', 'delete' => 'Delete',
            'change_status' => 'Change Status', 'manage' => 'Manage',
        ][\Illuminate\Support\Str::after($p, '.')] ?? ucfirst(\Illuminate\Support\Str::after($p, '.'));
        $moduleLabel = fn ($m) => [
            'b2b' => 'B2B', 'followups' => 'Follow-ups', 'couriers' => 'Courier',
        ][$m] ?? ucwords(str_replace('_', ' ', $m));
    @endphp

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Users &amp; roles — add team members and control their access</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add User</button>
    </div>
    <x-settings-nav active="users" />

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">User</th><th class="px-4 py-2.5">Email</th><th class="px-4 py-2.5">Phone</th><th class="px-4 py-2.5">Role / Access</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $u)
                        @php $rn = $u->getRoleNames()->first(); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5"><div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ strtoupper(substr($u->name, 0, 1)) }}</span><span class="font-medium text-slate-700">{{ $u->name }}</span></div></td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $u->email }}</td>
                            <td class="px-4 py-2.5 text-slate-500">{{ $u->phone ?? '—' }}</td>
                            <td class="px-4 py-2.5">
                                @if ($rn)
                                    <span class="rounded-full bg-violet-100 px-2 py-0.5 text-[11px] font-medium text-violet-700">{{ $rn }}</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-medium text-amber-700">Custom ({{ $u->getPermissionNames()->count() }} access)</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5"><button wire:click="toggleActive({{ $u->id }})" class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $u->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $u->is_active ? 'Active' : 'Inactive' }}</button></td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right"><button wire:click="edit({{ $u->id }})" class="text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button><button wire:click="delete({{ $u->id }})" wire:confirm="Remove this user?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No users yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $editingId ? 'Edit' : 'Add' }} User</h3>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-slate-500">Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-xs font-medium text-slate-500">Email *</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-xs font-medium text-slate-500">Phone</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-xs font-medium text-slate-500">Password {{ $editingId ? '(leave blank to keep)' : '*' }}</label><input type="password" wire:model="password" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-slate-500">Role / Access Preset *</label>
                        <select wire:model.live="role" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                            @foreach ($roles as $r)<option value="{{ $r }}">{{ $r }}</option>@endforeach
                            <option value="custom">⚙ Custom Access (pick modules below)</option>
                        </select>
                        @error('role')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    {{-- Permission matrix --}}
                    @if ($role === \App\Support\Roles::SUPER_ADMIN)
                        <div class="rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700 ring-1 ring-emerald-100">Super Admin has full access to every module and setting.</div>
                    @else
                        <div>
                            <div class="mb-1 flex items-center justify-between">
                                <label class="block text-xs font-medium text-slate-500">Module Access</label>
                                <span class="text-[11px] text-slate-400">{{ $role === 'custom' ? 'Tick what this user can access' : 'Preset (switch to Custom Access to edit)' }}</span>
                            </div>
                            <div class="grid grid-cols-1 gap-2 rounded-lg border border-slate-200 p-3 sm:grid-cols-2">
                                @foreach ($permissionGroups as $module => $perms)
                                    <div class="rounded-lg bg-slate-50 p-2.5">
                                        <div class="mb-1.5 text-xs font-semibold text-slate-700">{{ $moduleLabel($module) }}</div>
                                        <div class="flex flex-wrap gap-x-3 gap-y-1.5">
                                            @foreach ($perms as $perm)
                                                <label class="flex items-center gap-1.5 text-xs text-slate-600 {{ $role !== 'custom' ? 'opacity-60' : '' }}">
                                                    <input type="checkbox" wire:model="perms" value="{{ $perm }}" @disabled($role !== 'custom') class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                                                    {{ $permLabel($perm) }}
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300">Active account</label>

                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save User</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
