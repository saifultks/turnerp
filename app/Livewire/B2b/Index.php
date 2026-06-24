<?php

namespace App\Livewire\B2b;

use App\Enums\ClientType;
use App\Models\B2bClient;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Index extends Component
{
    use WithFileUploads, WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $type = '';

    #[Url]
    public string $category = '';

    // Client form modal
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $company_name = '';

    public ?string $contact_person = null;

    public ?string $phone = null;

    public ?string $email = null;

    public ?string $address = null;

    public string $client_type = 'retailer';

    public ?string $clientCategory = null;

    public ?int $assigned_to = null;

    public ?string $notes = null;

    // Import modal
    public bool $showImport = false;

    public $importFile = null;

    public string $importCategory = '';

    public function mount(): void
    {
        $this->authorize('b2b.view');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function analytics(): array
    {
        $now = Carbon::now();

        return [
            ['label' => 'New (this month)', 'count' => B2bClient::where('created_at', '>=', $now->copy()->startOfMonth())->count(), 'tone' => 'text-blue-600'],
            ['label' => 'Returning', 'count' => B2bClient::has('orders', '>=', 2)->count(), 'tone' => 'text-green-600'],
            ['label' => 'Inactive (30–90d)', 'count' => B2bClient::whereHas('orders', fn ($q) => $q->whereBetween('created_at', [$now->copy()->subDays(90), $now->copy()->subDays(30)]))
                ->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays(30)))->count(), 'tone' => 'text-amber-600'],
            ['label' => 'Lost (90d+)', 'count' => B2bClient::whereHas('orders')->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays(90)))->count(), 'tone' => 'text-rose-600'],
        ];
    }

    /** Cumulative reorder buckets: clients whose last order is older than N days. */
    public function reorderBuckets(): array
    {
        $now = Carbon::now();
        $bucket = fn (int $days) => B2bClient::whereHas('orders')
            ->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', $now->copy()->subDays($days)))
            ->count();

        return ['30' => $bucket(30), '60' => $bucket(60), '90' => $bucket(90)];
    }

    public function create(): void
    {
        $this->authorize('b2b.manage');
        $this->reset(['editingId', 'company_name', 'contact_person', 'phone', 'email', 'address', 'notes', 'assigned_to', 'clientCategory']);
        $this->client_type = 'retailer';
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('b2b.manage');
        $c = B2bClient::findOrFail($id);
        $this->editingId = $c->id;
        $this->fill($c->only(['company_name', 'contact_person', 'phone', 'email', 'address', 'notes', 'assigned_to']));
        $this->client_type = $c->client_type->value;
        $this->clientCategory = $c->category;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('b2b.manage');
        $data = $this->validate([
            'company_name' => 'required|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'client_type' => 'required|string',
            'clientCategory' => 'nullable|string|max:120',
            'assigned_to' => 'nullable|exists:users,id',
            'notes' => 'nullable|string',
        ]);

        $data['category'] = $data['clientCategory'];
        unset($data['clientCategory']);

        B2bClient::updateOrCreate(['id' => $this->editingId], $data);

        $this->showModal = false;
        session()->flash('saved', 'B2B client saved.');
    }

    public function openImport(): void
    {
        $this->authorize('b2b.manage');
        $this->reset(['importFile', 'importCategory']);
        $this->showImport = true;
    }

    public function import(): void
    {
        $this->authorize('b2b.manage');
        $this->validate([
            'importFile' => 'required|file|mimes:csv,txt|max:5120',
            'importCategory' => 'nullable|string|max:120',
        ]);

        $rows = array_map('str_getcsv', file($this->importFile->getRealPath()));
        $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($rows));
        $count = 0;

        DB::transaction(function () use ($rows, $header, &$count) {
            foreach ($rows as $row) {
                if (count(array_filter($row)) === 0) {
                    continue;
                }
                $d = array_combine($header, array_pad($row, count($header), null));
                $name = $d['company_name'] ?? $d['company'] ?? $d['name'] ?? null;
                if (blank($name)) {
                    continue;
                }
                B2bClient::create([
                    'company_name' => $name,
                    'contact_person' => $d['contact_person'] ?? $d['contact'] ?? null,
                    'phone' => $d['phone'] ?? null,
                    'email' => $d['email'] ?? null,
                    'address' => $d['address'] ?? null,
                    'client_type' => in_array($d['client_type'] ?? '', ['retailer', 'wholesaler', 'distributor', 'corporate'], true) ? $d['client_type'] : 'retailer',
                    'category' => $this->importCategory ?: ($d['category'] ?? 'Imported'),
                ]);
                $count++;
            }
        });

        $this->reset(['importFile', 'showImport']);
        session()->flash('saved', "{$count} clients imported".($this->importCategory ? " into '{$this->importCategory}'" : '').'.');
    }

    public function render()
    {
        $clients = B2bClient::query()
            ->with('assignee')
            ->withCount('orders')
            ->withSum('deliveredOrders as total_purchase', 'final_collected_amount')
            ->withMax('orders as last_order_at', 'created_at')
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('company_name', 'like', "%{$this->search}%")
                ->orWhere('contact_person', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")))
            ->when($this->type, fn ($q) => $q->where('client_type', $this->type))
            ->when($this->category, fn ($q) => $q->where('category', $this->category))
            ->orderBy('company_name')
            ->paginate(15);

        return view('livewire.b2b.index', [
            'clients' => $clients,
            'analytics' => $this->analytics(),
            'reorder' => $this->reorderBuckets(),
            'types' => ClientType::options(),
            'categories' => B2bClient::whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'salespeople' => User::orderBy('name')->pluck('name', 'id'),
        ])->layout('components.layouts.app', ['title' => 'B2B Clients']);
    }
}
