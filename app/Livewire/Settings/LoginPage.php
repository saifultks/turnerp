<?php

namespace App\Livewire\Settings;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class LoginPage extends Component
{
    use WithFileUploads;

    public Company $company;

    public string $login_headline = '';

    public string $login_tagline = '';

    public ?string $primary_color = '#4f46e5';

    public $bgImage = null;

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $this->company = auth()->user()->company;
        $this->login_headline = (string) $this->company->setting('login_headline');
        $this->login_tagline = (string) $this->company->setting('login_tagline');
        $this->primary_color = $this->company->primary_color ?: '#4f46e5';
    }

    public function save(): void
    {
        $this->authorize('settings.manage');
        $this->validate([
            'login_headline' => 'required|string|max:80',
            'login_tagline' => 'nullable|string|max:160',
            'primary_color' => 'nullable|string|max:16',
        ]);

        $this->company->update(['primary_color' => $this->primary_color ?: '#4f46e5']);
        $this->company->putSettings([
            'login_headline' => trim($this->login_headline) ?: 'Welcome back 👋',
            'login_tagline' => trim((string) $this->login_tagline),
        ]);

        session()->flash('saved', 'Login page updated.');
    }

    public function saveBg(): void
    {
        $this->authorize('settings.manage');
        $this->validate(['bgImage' => 'required|mimes:jpg,jpeg,png,webp,avif|max:4096']);

        if ($old = $this->company->setting('login_bg_image')) {
            Storage::disk('public')->delete($old);
        }
        $this->company->putSettings(['login_bg_image' => $this->bgImage->store('login-bg', 'public')]);
        $this->bgImage = null;
        session()->flash('saved', 'Background image updated.');
    }

    public function removeBg(): void
    {
        $this->authorize('settings.manage');
        if ($old = $this->company->setting('login_bg_image')) {
            Storage::disk('public')->delete($old);
        }
        $this->company->putSettings(['login_bg_image' => null]);
        session()->flash('saved', 'Background image removed.');
    }

    public function render()
    {
        return view('livewire.settings.login-page')
            ->layout('components.layouts.app', ['title' => 'Login Page']);
    }
}
