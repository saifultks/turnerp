<?php

namespace App\Livewire\Settings;

use App\Models\Company;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class CompanyForm extends Component
{
    use WithFileUploads;

    public Company $company;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:255')]
    public ?string $legal_name = null;

    #[Validate('nullable|email|max:255')]
    public ?string $email = null;

    #[Validate('nullable|string|max:40')]
    public ?string $phone = null;

    #[Validate('nullable|string|max:255')]
    public ?string $address = null;

    #[Validate('nullable|string|max:120')]
    public ?string $city = null;

    #[Validate('nullable|string|max:120')]
    public ?string $country = null;

    #[Validate('nullable|string|max:8')]
    public ?string $currency = null;

    #[Validate('nullable|string|max:16')]
    public ?string $primary_color = null;

    #[Validate('nullable|image|max:2048')]
    public $logo = null;

    public function mount(): void
    {
        $this->company = auth()->user()->company;
        $this->fill($this->company->only([
            'name', 'legal_name', 'email', 'phone', 'address',
            'city', 'country', 'currency', 'primary_color',
        ]));
    }

    public function save(): void
    {
        $this->authorize('settings.manage');

        $data = $this->validate();

        if ($this->logo) {
            if ($this->company->logo_path) {
                Storage::disk('public')->delete($this->company->logo_path);
            }
            $data['logo_path'] = $this->logo->store('logos', 'public');
        }

        unset($data['logo']);

        $this->company->update($data);
        $this->logo = null;

        session()->flash('saved', 'Company information updated.');
    }

    public function render()
    {
        return view('livewire.settings.company-form')
            ->layout('components.layouts.app', ['title' => 'Company Settings']);
    }
}
