<?php

namespace App\Livewire\Platform;

use App\Models\PlatformSetting;
use App\Support\Brand;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class Branding extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $tagline = '';

    public ?string $color = '#6366f1';

    public $logo = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        $this->name = Brand::name();
        $this->tagline = Brand::tagline();
        $this->color = Brand::color();
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        $this->validate([
            'name' => 'required|string|max:60',
            'tagline' => 'nullable|string|max:80',
            'color' => 'nullable|string|max:16',
        ]);

        PlatformSetting::put('platform.name', trim($this->name) ?: 'DTEX');
        PlatformSetting::put('platform.tagline', trim((string) $this->tagline));
        PlatformSetting::put('platform.color', $this->color ?: '#6366f1');

        session()->flash('platform', 'Branding saved.');
    }

    public function saveLogo(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        $this->validate(['logo' => 'required|mimes:jpg,jpeg,png,webp,avif,svg|max:2048']);

        if ($old = Brand::logo()) {
            Storage::disk('public')->delete($old);
        }
        PlatformSetting::put('platform.logo', $this->logo->store('platform', 'public'));
        $this->logo = null;
        session()->flash('platform', 'Logo updated.');
    }

    public function removeLogo(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
        if ($old = Brand::logo()) {
            Storage::disk('public')->delete($old);
        }
        PlatformSetting::put('platform.logo', '');
        session()->flash('platform', 'Logo removed.');
    }

    public function render()
    {
        return view('livewire.platform.branding')
            ->layout('components.layouts.platform', ['title' => 'Branding']);
    }
}
