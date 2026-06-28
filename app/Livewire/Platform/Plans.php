<?php

namespace App\Livewire\Platform;

use App\Models\Plan;
use App\Support\Features;
use Illuminate\Support\Str;
use Livewire\Component;

class Plans extends Component
{
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $price = '0';

    public string $interval = 'monthly';

    public ?string $max_users = null;

    /** @var array<int, string> enabled feature keys */
    public array $selectedFeatures = [];

    public bool $is_active = true;

    public int $sort_order = 0;

    public function mount(): void
    {
        abort_unless(auth()->user()?->isPlatformAdmin(), 403);
    }

    public function create(): void
    {
        $this->reset(['editingId', 'name', 'max_users', 'selectedFeatures']);
        $this->price = '0';
        $this->interval = 'monthly';
        $this->is_active = true;
        $this->sort_order = Plan::max('sort_order') + 1;
        $this->resetErrorBag();
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $p = Plan::findOrFail($id);
        $this->editingId = $p->id;
        $this->name = $p->name;
        $this->price = (string) $p->price;
        $this->interval = $p->interval;
        $this->max_users = $p->max_users !== null ? (string) $p->max_users : null;
        $this->selectedFeatures = array_values(array_intersect((array) ($p->features ?? []), Features::keys()));
        $this->is_active = $p->is_active;
        $this->sort_order = $p->sort_order;
        $this->showModal = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => 'required|string|max:120',
            'price' => 'required|numeric|min:0',
            'interval' => 'required|in:monthly,yearly',
            'max_users' => 'nullable|integer|min:1',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ]);

        $features = array_values(array_intersect($this->selectedFeatures, Features::keys()));

        $slug = Str::slug($data['name']) ?: 'plan';
        $base = $slug;
        $i = 1;
        while (Plan::where('slug', $slug)->when($this->editingId, fn ($q) => $q->where('id', '!=', $this->editingId))->exists()) {
            $slug = $base.'-'.++$i;
        }

        Plan::updateOrCreate(['id' => $this->editingId], [
            'name' => $data['name'],
            'slug' => $slug,
            'price' => $data['price'],
            'interval' => $data['interval'],
            'max_users' => $this->max_users !== null && $this->max_users !== '' ? (int) $this->max_users : null,
            'features' => $features,
            'is_active' => $data['is_active'],
            'sort_order' => $data['sort_order'],
        ]);

        $this->showModal = false;
        session()->flash('platform', 'Plan saved.');
    }

    public function delete(int $id): void
    {
        Plan::findOrFail($id)->delete();
        session()->flash('platform', 'Plan deleted.');
    }

    public function render()
    {
        return view('livewire.platform.plans', [
            'plans' => Plan::withCount('subscriptions')->orderBy('sort_order')->orderBy('price')->get(),
            'allFeatures' => Features::all(),
        ])->layout('components.layouts.platform', ['title' => 'Plans']);
    }
}
