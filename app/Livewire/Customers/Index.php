<?php

namespace App\Livewire\Customers;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Support\Tenancy;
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
    public string $status = '';

    #[Url]
    public string $city = '';

    #[Url]
    public string $source = '';

    #[Url]
    public int $perPage = 10;

    // Detail drawer
    public ?int $selectedId = null;

    public string $noteBody = '';

    // Add-address (drawer)
    public bool $showAddress = false;

    public string $aLabel = '';

    public string $aAddress = '';

    public ?string $aArea = null;

    public ?string $aCity = null;

    public ?string $aPhone = null;

    // Add/edit customer modal
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $ctype = 'retail';

    public string $cstatus = 'active';

    public ?string $phone = null;

    public ?string $email = null;

    public ?string $address = null;

    public ?string $cityField = null;

    public ?string $source_field = null;

    // Import
    public bool $showImport = false;

    public $importFile = null;

    public function mount(): void
    {
        $this->authorize('customers.view');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'type', 'status', 'city', 'source', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'type', 'status', 'city', 'source']);
        $this->resetPage();
    }

    protected function baseQuery()
    {
        return Customer::query()
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('phone', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->city, fn ($q) => $q->where('city', $this->city))
            ->when($this->source, fn ($q) => $q->where('source', $this->source));
    }

    public function kpis(): array
    {
        $monthStart = Carbon::now()->startOfMonth();
        $total = max(1, Customer::count());

        return [
            'total' => Customer::count(),
            'new' => Customer::where('created_at', '>=', $monthStart)->count(),
            'orders' => DB::table('orders')->where('company_id', Tenancy::id())->whereNotNull('customer_id')->count(),
            'revenue' => (float) DB::table('orders')->where('company_id', Tenancy::id())->where('status', OrderStatus::Delivered->value)->whereNotNull('customer_id')->sum('final_collected_amount'),
            'repeat' => Customer::has('orders', '>=', 2)->count(),
            'repeat_pct' => round(Customer::has('orders', '>=', 2)->count() / $total * 100, 1),
        ];
    }

    // --- Drawer ---

    public function selectCustomer(int $id): void
    {
        $this->selectedId = $id;
        $this->reset(['noteBody', 'showAddress', 'aLabel', 'aAddress', 'aArea', 'aCity', 'aPhone']);
    }

    public function closeDrawer(): void
    {
        $this->selectedId = null;
    }

    public function addNote(): void
    {
        $this->authorize('customers.manage');
        $this->validate(['noteBody' => 'required|string|max:2000']);
        Customer::findOrFail($this->selectedId)->customerNotes()->create([
            'user_id' => auth()->id(),
            'body' => $this->noteBody,
        ]);
        $this->noteBody = '';
        session()->flash('saved', 'Note added.');
    }

    public function addAddress(): void
    {
        $this->authorize('customers.manage');
        $this->validate([
            'aAddress' => 'required|string|max:255',
            'aLabel' => 'nullable|string|max:60',
            'aArea' => 'nullable|string|max:120',
            'aCity' => 'nullable|string|max:120',
            'aPhone' => 'nullable|string|max:40',
        ]);
        Customer::findOrFail($this->selectedId)->addresses()->create([
            'label' => $this->aLabel ?: 'Address',
            'address' => $this->aAddress,
            'area' => $this->aArea,
            'city' => $this->aCity,
            'phone' => $this->aPhone,
        ]);
        $this->reset(['showAddress', 'aLabel', 'aAddress', 'aArea', 'aCity', 'aPhone']);
        session()->flash('saved', 'Address added.');
    }

    public function deleteAddress(int $id): void
    {
        $this->authorize('customers.manage');
        CustomerAddress::findOrFail($id)->delete();
        session()->flash('saved', 'Address removed.');
    }

    // --- Add/edit customer ---

    public function create(): void
    {
        $this->authorize('customers.manage');
        $this->reset(['editingId', 'name', 'phone', 'email', 'address', 'cityField', 'source_field']);
        $this->ctype = 'retail';
        $this->cstatus = 'active';
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('customers.manage');
        $c = Customer::findOrFail($id);
        $this->editingId = $c->id;
        $this->name = $c->name;
        $this->ctype = $c->type;
        $this->cstatus = $c->status;
        $this->phone = $c->phone;
        $this->email = $c->email;
        $this->address = $c->address;
        $this->cityField = $c->city;
        $this->source_field = $c->source;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('customers.manage');
        $this->validate([
            'name' => 'required|string|max:255',
            'ctype' => 'required|in:retail,wholesale',
            'cstatus' => 'required|in:active,inactive',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:255',
            'cityField' => 'nullable|string|max:120',
            'source_field' => 'nullable|string|max:120',
        ]);

        Customer::updateOrCreate(['id' => $this->editingId], [
            'name' => $this->name,
            'type' => $this->ctype,
            'status' => $this->cstatus,
            'phone' => $this->phone,
            'email' => $this->email,
            'address' => $this->address,
            'city' => $this->cityField,
            'source' => $this->source_field,
        ]);

        $this->showModal = false;
        session()->flash('saved', 'Customer saved.');
    }

    // --- Import / Export ---

    public function import(): void
    {
        $this->authorize('customers.manage');
        $this->validate(['importFile' => 'required|file|mimes:csv,txt|max:5120']);

        $rows = array_map('str_getcsv', file($this->importFile->getRealPath()));
        $header = array_map(fn ($h) => strtolower(trim($h)), array_shift($rows));
        $count = 0;

        DB::transaction(function () use ($rows, $header, &$count) {
            foreach ($rows as $row) {
                if (count(array_filter($row)) === 0) {
                    continue;
                }
                $d = array_combine($header, array_pad($row, count($header), null));
                if (blank($d['name'] ?? null) && blank($d['phone'] ?? null)) {
                    continue;
                }
                Customer::updateOrCreate(
                    ['phone' => $d['phone'] ?? null],
                    [
                        'name' => $d['name'] ?? 'Unknown',
                        'email' => $d['email'] ?? null,
                        'city' => $d['city'] ?? null,
                        'type' => in_array($d['type'] ?? '', ['retail', 'wholesale'], true) ? $d['type'] : 'retail',
                        'source' => $d['source'] ?? 'import',
                    ]
                );
                $count++;
            }
        });

        $this->reset(['importFile', 'showImport']);
        session()->flash('saved', "{$count} customers imported.");
    }

    public function export()
    {
        $customers = $this->baseQuery()->withCount('orders')->get();

        return response()->streamDownload(function () use ($customers) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Code', 'Name', 'Type', 'Status', 'Phone', 'Email', 'City', 'Orders', 'Source']);
            foreach ($customers as $c) {
                fputcsv($h, [$c->code, $c->name, $c->type, $c->status, $c->phone, $c->email, $c->city, $c->orders_count, $c->source]);
            }
            fclose($h);
        }, 'customers-'.now()->format('Ymd-His').'.csv');
    }

    private function orderSummary(Customer $customer): array
    {
        $byStatus = $customer->orders()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $cancelled = (int) ($byStatus[OrderStatus::Cancel->value] ?? 0);
        $delivered = (int) ($byStatus[OrderStatus::Delivered->value] ?? 0);
        $total = (int) $byStatus->sum();
        $spent = (float) $customer->deliveredOrders()->sum('final_collected_amount');

        return [
            'total' => $total,
            'completed' => $delivered,
            'pending' => $total - $delivered - $cancelled,
            'cancelled' => $cancelled,
            'spent' => $spent,
            'avg' => $delivered > 0 ? $spent / $delivered : 0,
        ];
    }

    public function render()
    {
        $customers = $this->baseQuery()
            ->withCount('orders')
            ->withSum('deliveredOrders as total_spent', 'final_collected_amount')
            ->latest()
            ->paginate($this->perPage);

        $selected = $this->selectedId
            ? Customer::with(['orders' => fn ($q) => $q->latest()->limit(6), 'addresses', 'customerNotes.user'])->find($this->selectedId)
            : null;

        return view('livewire.customers.index', [
            'customers' => $customers,
            'kpis' => $this->kpis(),
            'selected' => $selected,
            'summary' => $selected ? $this->orderSummary($selected) : null,
            'cities' => Customer::whereNotNull('city')->distinct()->orderBy('city')->pluck('city'),
            'sources' => Customer::whereNotNull('source')->distinct()->orderBy('source')->pluck('source'),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Customers']);
    }
}
