<?php

namespace App\Livewire\Settings;

use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Profile extends Component
{
    public string $name = '';

    public string $email = '';

    public ?string $phone = null;

    public string $current_password = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $u = auth()->user();
        $this->name = $u->name;
        $this->email = $u->email;
        $this->phone = $u->phone;
    }

    public function saveProfile(): void
    {
        $u = auth()->user();
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($u->id)],
            'phone' => 'nullable|string|max:40',
        ]);
        $u->update($data);
        session()->flash('saved', 'Profile updated.');
    }

    public function changePassword(): void
    {
        $this->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|confirmed',
        ]);
        auth()->user()->update(['password' => Hash::make($this->password)]);
        $this->reset(['current_password', 'password', 'password_confirmation']);
        session()->flash('saved', 'Password changed.');
    }

    public function render()
    {
        return view('livewire.settings.profile', [
            'user' => auth()->user(),
        ])->layout('components.layouts.app', ['title' => 'Profile']);
    }
}
