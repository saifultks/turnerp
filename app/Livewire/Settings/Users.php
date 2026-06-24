<?php

namespace App\Livewire\Settings;

use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class Users extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public string $role = '';

    /** @var array<int, string> selected permission names (used when role = custom) */
    public array $perms = [];

    public string $password = '';

    public bool $is_active = true;

    public function mount(): void
    {
        $this->authorize('users.manage');
    }

    /** Permissions a preset role grants (Super Admin = everything). */
    private function presetPerms(string $role): array
    {
        if ($role === Roles::SUPER_ADMIN) {
            return Roles::allPermissions();
        }

        return Roles::rolePermissions()[$role] ?? [];
    }

    /** When a preset role is chosen, mirror its permissions into the matrix. */
    public function updatedRole(string $value): void
    {
        if ($value !== 'custom') {
            $this->perms = $this->presetPerms($value);
        }
    }

    public function create(): void
    {
        $this->authorize('users.manage');
        $this->reset(['editingId', 'name', 'email', 'phone', 'password']);
        $this->role = Roles::FOLLOWUP_EXECUTIVE;
        $this->perms = $this->presetPerms($this->role);
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('users.manage');
        $u = User::findOrFail($id);
        $this->editingId = $u->id;
        $this->name = $u->name;
        $this->email = $u->email;
        $this->phone = $u->phone;
        $roleName = $u->getRoleNames()->first();
        $this->role = $roleName ?: 'custom';
        $this->perms = $roleName ? $this->presetPerms($roleName) : $u->getPermissionNames()->all();
        $this->is_active = $u->is_active;
        $this->password = '';
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('users.manage');
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'phone' => 'nullable|string|max:40',
            'role' => ['required', 'string', Rule::in([...Roles::allRoles(), 'custom'])],
            'perms' => 'array',
            'password' => $this->editingId ? 'nullable|string|min:8' : 'required|string|min:8',
            'is_active' => 'boolean',
        ]);

        // Safety: don't let an admin lock themselves out by demoting their own account.
        if ($this->editingId === auth()->id() && $this->role !== Roles::SUPER_ADMIN && auth()->user()->hasRole(Roles::SUPER_ADMIN)) {
            $this->addError('role', 'You cannot change your own Super Admin role.');

            return;
        }

        $attrs = [
            'company_id' => auth()->user()->company_id,
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'], 'is_active' => $data['is_active'],
        ];
        if ($this->password) {
            $attrs['password'] = Hash::make($this->password);
        }

        $user = User::updateOrCreate(['id' => $this->editingId], $attrs);

        if ($this->role === 'custom') {
            $user->syncRoles([]);
            $user->syncPermissions(array_values(array_intersect($this->perms, Roles::allPermissions())));
        } else {
            $user->syncRoles([$this->role]);
            $user->syncPermissions([]);
        }

        $this->showModal = false;
        session()->flash('saved', 'User saved.');
    }

    public function toggleActive(int $id): void
    {
        $this->authorize('users.manage');
        if ($id === auth()->id()) {
            session()->flash('saved', 'You cannot deactivate your own account.');

            return;
        }
        $u = User::findOrFail($id);
        $u->update(['is_active' => ! $u->is_active]);
    }

    public function delete(int $id): void
    {
        $this->authorize('users.manage');
        if ($id === auth()->id()) {
            session()->flash('saved', 'You cannot delete your own account.');

            return;
        }
        User::findOrFail($id)->delete();
        session()->flash('saved', 'User removed.');
    }

    public function render()
    {
        return view('livewire.settings.users', [
            'users' => User::with('roles')->where('company_id', auth()->user()->company_id)->orderBy('name')->get(),
            'roles' => Roles::allRoles(),
            'permissionGroups' => Roles::permissionGroups(),
        ])->layout('components.layouts.app', ['title' => 'Users & Roles']);
    }
}
