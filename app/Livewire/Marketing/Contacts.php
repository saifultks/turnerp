<?php

namespace App\Livewire\Marketing;

use App\Models\MarketingContact;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Contacts extends Component
{
    use WithFileUploads, WithPagination;

    public string $search = '';

    public bool $showImport = false;

    public $importFile = null;

    public string $typeFilter = '';

    // Manual add
    public bool $showModal = false;

    public string $name = '';

    public ?string $phone = null;

    public ?string $email = null;

    public ?string $tag = null;

    public string $type = 'b2c';

    public function mount(): void
    {
        $this->authorize('marketing.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingTypeFilter(): void
    {
        $this->resetPage();
    }

    public function create(): void
    {
        $this->authorize('marketing.manage');
        $this->reset(['name', 'phone', 'email', 'tag']);
        $this->type = 'b2c';
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('marketing.manage');
        $this->validate(['name' => 'nullable|string|max:255', 'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:255', 'tag' => 'nullable|string|max:60', 'type' => 'required|in:b2c,b2b']);
        MarketingContact::create(['name' => $this->name, 'phone' => $this->phone, 'email' => $this->email, 'tag' => $this->tag, 'type' => $this->type]);
        $this->showModal = false;
        session()->flash('saved', 'Contact added.');
    }

    public function toggleSubscribed(int $id): void
    {
        $this->authorize('marketing.manage');
        $c = MarketingContact::findOrFail($id);
        $c->update(['subscribed' => ! $c->subscribed]);
    }

    public function import()
    {
        $this->authorize('marketing.manage');
        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:5120']);

        $rows = array_map('str_getcsv', file($this->importFile->getRealPath()));
        $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($rows));
        $count = 0;

        DB::transaction(function () use ($rows, $header, &$count) {
            foreach ($rows as $row) {
                if (count(array_filter($row)) === 0) {
                    continue;
                }
                $data = array_combine($header, array_pad($row, count($header), null));
                MarketingContact::create([
                    'name' => $data['name'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'tag' => $data['tag'] ?? 'imported',
                ]);
                $count++;
            }
        });

        $this->reset(['importFile', 'showImport']);
        session()->flash('saved', "{$count} contacts imported.");
    }

    public function delete(int $id): void
    {
        $this->authorize('marketing.manage');
        MarketingContact::findOrFail($id)->delete();
        session()->flash('saved', 'Contact removed.');
    }

    public function render()
    {
        $contacts = MarketingContact::query()
            ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->search, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%")->orWhere('email', 'like', "%{$this->search}%")))
            ->latest()->paginate(20);

        return view('livewire.marketing.contacts', [
            'contacts' => $contacts,
            'totals' => [
                'all' => MarketingContact::count(),
                'b2c' => MarketingContact::where('type', 'b2c')->count(),
                'b2b' => MarketingContact::where('type', 'b2b')->count(),
            ],
        ])->layout('components.layouts.app', ['title' => 'Marketing Contacts']);
    }
}
