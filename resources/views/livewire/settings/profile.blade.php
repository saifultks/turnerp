<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Manage your profile</p></div>
    <x-settings-nav active="profile" />

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <div class="flex items-center gap-3">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-blue-100 text-xl font-bold text-blue-700">{{ strtoupper(substr($user->name, 0, 1)) }}</div>
                <div><div class="text-sm font-semibold text-slate-800">{{ $user->name }}</div><div class="text-xs text-slate-400">{{ $user->getRoleNames()->first() ?? 'User' }}</div></div>
            </div>
            <form wire:submit="saveProfile" class="mt-4 space-y-3">
                <div><label class="block text-xs font-medium text-slate-500">Full Name</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="block text-xs font-medium text-slate-500">Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="block text-xs font-medium text-slate-500">Phone</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                <button type="submit" class="w-full rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Profile</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Change Password</h2>
            <form wire:submit="changePassword" class="mt-4 space-y-3">
                <div><label class="block text-xs font-medium text-slate-500">Current Password</label><input type="password" wire:model="current_password" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('current_password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="block text-xs font-medium text-slate-500">New Password</label><input type="password" wire:model="password" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                <div><label class="block text-xs font-medium text-slate-500">Confirm New Password</label><input type="password" wire:model="password_confirmation" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                <button type="submit" class="w-full rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700">Update Password</button>
            </form>
        </div>
    </div>
</div>
