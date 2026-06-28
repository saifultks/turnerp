<?php

namespace App\Livewire\Settings;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class InvoiceSettings extends Component
{
    use WithFileUploads;

    public Company $company;

    public string $invoice_title = '';

    public string $invoice_thanks = '';

    public ?string $invoice_footer_note = '';

    public bool $invoice_show_branding = true;

    public $logo = null;

    public function mount(): void
    {
        $this->authorize('settings.manage');
        $this->company = auth()->user()->company;
        $this->invoice_title = (string) $this->company->setting('invoice_title');
        $this->invoice_thanks = (string) $this->company->setting('invoice_thanks');
        $this->invoice_footer_note = (string) $this->company->setting('invoice_footer_note');
        $this->invoice_show_branding = (bool) $this->company->setting('invoice_show_branding');
    }

    public function save(): void
    {
        $this->authorize('settings.manage');
        $this->validate([
            'invoice_title' => 'required|string|max:60',
            'invoice_thanks' => 'nullable|string|max:160',
            'invoice_footer_note' => 'nullable|string|max:500',
            'invoice_show_branding' => 'boolean',
        ]);

        $this->company->putSettings([
            'invoice_title' => trim($this->invoice_title) ?: 'Customer Invoice',
            'invoice_thanks' => trim((string) $this->invoice_thanks),
            'invoice_footer_note' => trim((string) $this->invoice_footer_note),
            'invoice_show_branding' => $this->invoice_show_branding,
        ]);

        session()->flash('saved', 'Invoice settings saved.');
    }

    public function saveLogo(): void
    {
        $this->authorize('settings.manage');
        $this->validate(['logo' => 'required|mimes:jpg,jpeg,png,gif,webp,avif,svg|max:2048']);

        if ($this->company->logo_path) {
            Storage::disk('public')->delete($this->company->logo_path);
        }
        $this->company->update(['logo_path' => $this->logo->store('logos', 'public')]);
        $this->logo = null;
        session()->flash('saved', 'Logo updated.');
    }

    public function removeLogo(): void
    {
        $this->authorize('settings.manage');
        if ($this->company->logo_path) {
            Storage::disk('public')->delete($this->company->logo_path);
            $this->company->update(['logo_path' => null]);
        }
        session()->flash('saved', 'Logo removed.');
    }

    public function render()
    {
        return view('livewire.settings.invoice-settings')
            ->layout('components.layouts.app', ['title' => 'Invoice Settings']);
    }
}
