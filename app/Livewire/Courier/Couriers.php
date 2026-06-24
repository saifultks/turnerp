<?php

namespace App\Livewire\Courier;

use App\Enums\CourierServiceType;
use App\Enums\CourierType;
use App\Enums\ShipmentStatus;
use App\Models\Courier;
use App\Models\IntegrationConnection;
use App\Models\Shipment;
use App\Support\IntegrationProviders;
use Illuminate\Support\Facades\Http;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Couriers extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $serviceType = '';

    #[Url]
    public int $perPage = 10;

    public ?int $selectedId = null;

    // Add / edit modal
    public bool $showModal = false;

    public ?int $editingId = null;

    public string $name = '';

    public ?string $type = null;

    public string $service_type = 'regular';

    public ?string $phone = null;

    public ?string $email = null;

    public ?string $website = null;

    public ?string $address = null;

    public ?string $coverage_area = 'All Over Bangladesh';

    public ?string $districts_covered = null;

    public ?string $delivery_time = null;

    public bool $cod_support = true;

    public ?string $max_cod_amount = null;

    public ?string $weight_limit = null;

    public ?string $pickup_time = null;

    public string $default_charge = '60';

    public bool $is_active = true;

    // Connect API modal
    public bool $showApiModal = false;

    public ?int $apiCourierId = null;

    public string $apiProvider = 'steadfast';

    public array $apiCreds = [];

    public function mount(): void
    {
        $this->authorize('couriers.view');
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'serviceType', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'serviceType']);
        $this->resetPage();
    }

    public function kpis(): array
    {
        $total = Courier::count();
        $active = Courier::where('is_active', true)->count();
        $shipments = Shipment::count();
        $delivered = Shipment::where('status', ShipmentStatus::Delivered->value)->count();
        $cod = (float) Shipment::where('status', ShipmentStatus::Delivered->value)->sum('collected_amount');

        return [
            'total' => $total,
            'active' => $active,
            'active_pct' => $total ? round($active / $total * 100) : 0,
            'shipments' => $shipments,
            'delivered' => $delivered,
            'success_pct' => $shipments ? round($delivered / $shipments * 100, 1) : 0,
            'cod' => $cod,
        ];
    }

    // --- Drawer ---

    public function selectCourier(int $id): void
    {
        $this->selectedId = $id;
    }

    public function closeDrawer(): void
    {
        $this->selectedId = null;
    }

    public function toggleActive(int $id): void
    {
        $this->authorize('couriers.manage');
        $c = Courier::findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
        session()->flash('saved', $c->name.' '.($c->is_active ? 'activated' : 'deactivated').'.');
    }

    // --- Add / edit ---

    public function create(): void
    {
        $this->authorize('couriers.manage');
        $this->reset(['editingId', 'name', 'type', 'phone', 'email', 'website', 'address', 'districts_covered', 'delivery_time', 'max_cod_amount', 'weight_limit', 'pickup_time']);
        $this->service_type = 'regular';
        $this->coverage_area = 'All Over Bangladesh';
        $this->cod_support = true;
        $this->default_charge = '60';
        $this->is_active = true;
        $this->showModal = true;
    }

    public function edit(int $id): void
    {
        $this->authorize('couriers.manage');
        $c = Courier::findOrFail($id);
        $this->editingId = $c->id;
        $this->fill($c->only(['name', 'phone', 'email', 'website', 'address', 'coverage_area', 'delivery_time', 'weight_limit', 'pickup_time', 'cod_support', 'is_active']));
        $this->type = $c->type?->value;
        $this->service_type = $c->service_type?->value ?? 'regular';
        $this->districts_covered = (string) $c->districts_covered;
        $this->max_cod_amount = $c->max_cod_amount !== null ? (string) $c->max_cod_amount : null;
        $this->default_charge = (string) $c->default_charge;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('couriers.manage');
        $data = $this->validate([
            'name' => 'required|string|max:255',
            'type' => 'nullable|string',
            'service_type' => 'required|string',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'coverage_area' => 'nullable|string|max:255',
            'districts_covered' => 'nullable|integer|min:0',
            'delivery_time' => 'nullable|string|max:60',
            'cod_support' => 'boolean',
            'max_cod_amount' => 'nullable|numeric|min:0',
            'weight_limit' => 'nullable|string|max:60',
            'pickup_time' => 'nullable|string|max:60',
            'default_charge' => 'numeric|min:0',
            'is_active' => 'boolean',
        ]);

        $data['type'] = $data['type'] ?: 'manual';
        Courier::updateOrCreate(['id' => $this->editingId], $data);

        $this->showModal = false;
        session()->flash('saved', 'Courier saved.');
    }

    // --- Connect API (integration on this page) ---

    public function connectApi(int $courierId): void
    {
        $this->authorize('couriers.manage');
        $courier = Courier::findOrFail($courierId);
        $this->apiCourierId = $courierId;

        $existing = $courier->integration;
        $this->apiProvider = $existing?->platform ?? ($courier->type?->value && IntegrationProviders::get('courier', $courier->type->value) ? $courier->type->value : 'steadfast');
        $this->apiCreds = $existing?->credentials ?? [];
        foreach (IntegrationProviders::fields('courier', $this->apiProvider) as $key => $def) {
            $this->apiCreds[$key] ??= $def['default'] ?? '';
        }
        $this->showApiModal = true;
    }

    public function updatedApiProvider(): void
    {
        $this->apiCreds = [];
        foreach (IntegrationProviders::fields('courier', $this->apiProvider) as $key => $def) {
            $this->apiCreds[$key] = $def['default'] ?? '';
        }
    }

    public function saveApi(): void
    {
        $this->authorize('couriers.manage');
        $courier = Courier::findOrFail($this->apiCourierId);
        $fields = IntegrationProviders::fields('courier', $this->apiProvider);

        $rules = [];
        foreach ($fields as $key => $def) {
            $rules["apiCreds.{$key}"] = ($def['required'] ?? false) ? 'required|string' : 'nullable|string';
        }
        $this->validate($rules);

        // Reachability test → connected/not_connected.
        $base = $this->apiCreds['base_url'] ?? null;
        $status = 'not_connected';
        if ($base) {
            try {
                $status = Http::timeout(8)->get($base)->status() < 500 ? 'connected' : 'error';
            } catch (\Throwable $e) {
                $status = 'error';
            }
        }

        IntegrationConnection::updateOrCreate(
            ['category' => 'courier', 'courier_id' => $courier->id],
            [
                'platform' => $this->apiProvider,
                'name' => $courier->name.' API',
                'base_url' => $base,
                'credentials' => $this->apiCreds,
                'is_active' => true,
                'status' => $status,
            ]
        );

        $this->showApiModal = false;
        session()->flash('saved', "{$courier->name} API ".($status === 'connected' ? 'connected ✓' : 'saved ('.$status.')').'.');
    }

    public function disconnectApi(int $courierId): void
    {
        $this->authorize('couriers.manage');
        IntegrationConnection::where('category', 'courier')->where('courier_id', $courierId)->delete();
        session()->flash('saved', 'API disconnected.');
    }

    private function performance(Courier $courier): array
    {
        $counts = $courier->shipments()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');

        $delivered = $courier->shipments()->where('status', ShipmentStatus::Delivered->value);

        return [
            'total' => (int) $counts->sum(),
            'delivered' => (int) ($counts[ShipmentStatus::Delivered->value] ?? 0),
            'transit' => (int) ($counts[ShipmentStatus::InTransit->value] ?? 0),
            'returned' => (int) ($counts[ShipmentStatus::Returned->value] ?? 0),
            'cancelled' => (int) ($counts[ShipmentStatus::Cancelled->value] ?? 0),
            'cod_collected' => (float) (clone $delivered)->sum('collected_amount'),
            'cod_pending' => (float) (clone $delivered)->whereNull('remitted_at')->sum('collected_amount'),
        ];
    }

    public function render()
    {
        $couriers = Courier::query()
            ->with('integration')
            ->withCount('shipments')
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('website', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->when($this->status, fn ($q) => $q->where('is_active', $this->status === 'active'))
            ->when($this->serviceType, fn ($q) => $q->where('service_type', $this->serviceType))
            ->orderBy('name')
            ->paginate($this->perPage);

        $selected = $this->selectedId ? Courier::with('integration')->find($this->selectedId) : null;

        return view('livewire.courier.couriers', [
            'couriers' => $couriers,
            'kpis' => $this->kpis(),
            'selected' => $selected,
            'perf' => $selected ? $this->performance($selected) : null,
            'serviceTypes' => CourierServiceType::options(),
            'brandTypes' => CourierType::options(),
            'apiProviders' => IntegrationProviders::for('courier'),
            'apiFields' => $this->apiProvider ? IntegrationProviders::fields('courier', $this->apiProvider) : [],
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Courier Management']);
    }
}
