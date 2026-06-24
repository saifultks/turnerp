<?php

namespace App\Livewire\Orders;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShipmentStatus;
use App\Models\Courier;
use App\Models\IntegrationConnection;
use App\Models\Order;
use App\Models\Shipment;
use App\Services\Courier\CourierManager;
use App\Services\OrderStatusManager;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $paymentMethod = '';

    #[Url]
    public string $courier = '';

    #[Url]
    public string $source = '';

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    #[Url]
    public int $perPage = 10;

    /** When true this page shows B2B orders only; otherwise retail (non-B2B) only. */
    public bool $b2bScope = false;

    // Detail drawer
    public ?int $selectedId = null;

    // Send-to-courier modal
    public bool $showCourierModal = false;

    public ?int $courierOrderId = null;

    public ?int $sendCourierId = null;

    public string $sendCod = '';

    public string $sendCharge = '';

    // Status-change modal
    public bool $showStatusModal = false;

    public ?int $statusOrderId = null;

    public string $targetStatus = '';

    public string $note = '';

    public ?string $final_collected_amount = null;

    public string $payment_method = '';

    public ?string $delivery_date = null;

    public string $courier_name = '';

    public ?string $delivery_charge = null;

    public string $tracking_number = '';

    public function mount(): void
    {
        $this->b2bScope = request()->routeIs('b2b.*');
        $this->authorize($this->b2bScope ? 'b2b.view' : 'orders.view');
    }

    /** Apply the retail/B2B split: B2B pages show b2b orders, retail hides them. */
    protected function applyScope($query)
    {
        return $query->when(
            $this->b2bScope,
            fn ($q) => $q->whereNotNull('b2b_client_id'),
            fn ($q) => $q->whereNull('b2b_client_id'),
        );
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'status', 'paymentMethod', 'courier', 'source', 'dateFrom', 'dateTo', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function setStatus(string $status): void
    {
        $this->status = $this->status === $status ? '' : $status;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'status', 'paymentMethod', 'courier', 'source', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    /** Base query with every active filter applied. */
    protected function baseQuery()
    {
        return $this->applyScope(Order::query())
            ->with(['customer', 'b2bClient'])
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('order_number', 'like', "%{$this->search}%")
                    ->orWhere('shipping_name', 'like', "%{$this->search}%")
                    ->orWhere('shipping_phone', 'like', "%{$this->search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%"));
            }))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->paymentMethod, fn ($q) => $q->where('payment_method', $this->paymentMethod))
            ->when($this->courier, fn ($q) => $q->where('courier_name', $this->courier))
            ->when($this->source, fn ($q) => $q->where('source', $this->source))
            ->when($this->dateFrom, fn ($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn ($q) => $q->whereDate('created_at', '<=', $this->dateTo));
    }

    /** Status cards: count + percentage of total for every status. */
    public function statusCards(): array
    {
        $counts = $this->applyScope(Order::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $total = max(1, $counts->sum());

        $cases = $this->b2bScope ? OrderStatus::b2bStatuses() : OrderStatus::retailStatuses();

        return collect($cases)->map(fn (OrderStatus $s) => [
            'value' => $s->value,
            'label' => $s->label(),
            'count' => (int) ($counts[$s->value] ?? 0),
            'pct' => round(($counts[$s->value] ?? 0) / $total * 100, 1),
            'color' => $s->color(),
        ])->all();
    }

    public function selectOrder(int $id): void
    {
        $this->selectedId = $id;
    }

    public function closeDrawer(): void
    {
        $this->selectedId = null;
    }

    public function export()
    {
        $this->authorize($this->b2bScope ? 'b2b.view' : 'orders.view');
        $orders = $this->baseQuery()->latest()->get();

        return response()->streamDownload(function () use ($orders) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Order', 'Customer', 'Phone', 'Source', 'Date', 'Amount', 'Collected', 'Status', 'Payment', 'Courier']);
            foreach ($orders as $o) {
                fputcsv($h, [
                    $o->order_number,
                    $o->customer?->name ?? $o->shipping_name,
                    $o->customer?->phone ?? $o->shipping_phone,
                    $o->source?->label(),
                    $o->created_at->format('Y-m-d H:i'),
                    $o->total,
                    $o->final_collected_amount,
                    $o->status->label(),
                    $o->payment_method?->label(),
                    $o->courier_name,
                ]);
            }
            fclose($h);
        }, 'orders-'.now()->format('Ymd-His').'.csv');
    }

    // --- Status change modal ---

    public function openStatusModal(int $orderId): void
    {
        $this->authorize($this->b2bScope ? 'b2b.manage' : 'orders.change_status');
        $this->resetStatusForm();
        $this->statusOrderId = $orderId;
        $this->showStatusModal = true;
    }

    public function changeStatus(OrderStatusManager $manager): void
    {
        $this->authorize($this->b2bScope ? 'b2b.manage' : 'orders.change_status');

        $target = OrderStatus::tryFrom($this->targetStatus);
        if (! $target) {
            throw ValidationException::withMessages(['targetStatus' => 'Choose a status.']);
        }

        $order = Order::findOrFail($this->statusOrderId);

        $manager->change($order, $target, [
            'note' => $this->note,
            'final_collected_amount' => $this->final_collected_amount,
            'payment_method' => $this->payment_method ?: null,
            'delivery_date' => $this->delivery_date,
            'courier_name' => $this->courier_name ?: null,
            'delivery_charge' => $this->delivery_charge,
            'tracking_number' => $this->tracking_number,
        ], auth()->user());

        $this->showStatusModal = false;
        $this->resetStatusForm();
        session()->flash('saved', "Order {$order->order_number} updated to {$target->label()}.");
    }

    protected function resetStatusForm(): void
    {
        $this->reset([
            'statusOrderId', 'targetStatus', 'note', 'final_collected_amount',
            'payment_method', 'delivery_date', 'courier_name', 'delivery_charge', 'tracking_number',
        ]);
    }

    // --- Send to courier (API dispatch) ---

    /** Couriers that have an active, connected API integration. */
    public function availableCouriers()
    {
        return IntegrationConnection::query()
            ->where('category', 'courier')->whereNotNull('courier_id')
            ->where('is_active', true)->where('status', 'connected')
            ->with('courier')->get()
            ->filter(fn ($c) => $c->courier)
            ->map(fn ($c) => [
                'id' => $c->courier_id,
                'name' => $c->courier->name,
                'provider' => $c->providerLabel(),
                'charge' => (float) $c->courier->default_charge,
            ])->unique('id')->values();
    }

    public function openCourierModal(int $orderId): void
    {
        $this->authorize($this->b2bScope ? 'b2b.manage' : 'orders.change_status');
        $order = Order::findOrFail($orderId);
        $couriers = $this->availableCouriers();

        $this->courierOrderId = $orderId;
        $this->sendCourierId = $couriers->first()['id'] ?? null;
        $this->sendCod = (string) $order->total;
        $this->sendCharge = (string) ($couriers->first()['charge'] ?? 0);
        $this->showCourierModal = true;
    }

    public function updatedSendCourierId($value): void
    {
        $match = $this->availableCouriers()->firstWhere('id', (int) $value);
        if ($match) {
            $this->sendCharge = (string) $match['charge'];
        }
    }

    public function dispatchToCourier(CourierManager $courierManager): void
    {
        $this->authorize($this->b2bScope ? 'b2b.manage' : 'orders.change_status');
        $this->validate([
            'sendCourierId' => 'required|exists:couriers,id',
            'sendCod' => 'nullable|numeric|min:0',
            'sendCharge' => 'nullable|numeric|min:0',
        ]);

        $order = Order::findOrFail($this->courierOrderId);
        $courier = Courier::findOrFail($this->sendCourierId);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier_id' => $courier->id,
            'status' => ShipmentStatus::InTransit,
            'cod_amount' => $this->sendCod ?: 0,
            'courier_charge' => $this->sendCharge ?: 0,
            'shipped_at' => now(),
        ]);

        $result = $courierManager->dispatch($shipment);
        $tracking = $result['tracking_number'] ?? null;
        if ($tracking) {
            $shipment->update(['tracking_number' => $tracking]);
        }

        $from = $order->status;
        $order->update([
            'courier_name' => $courier->name,
            'tracking_number' => $tracking,
            'status' => OrderStatus::Shipped,
        ]);
        $order->statusHistories()->create([
            'user_id' => auth()->id(),
            'from_status' => $from,
            'to_status' => OrderStatus::Shipped,
            'note' => "Sent to {$courier->name} via API".($tracking ? " · tracking {$tracking}" : ''),
        ]);

        $this->showCourierModal = false;

        if (! empty($result['error'])) {
            session()->flash('saved', "Sent to {$courier->name}; API reported an issue so a fallback tracking {$tracking} was assigned.");
        } else {
            session()->flash('saved', "Order {$order->order_number} sent to {$courier->name}".($tracking ? " · tracking {$tracking}" : '').'.');
        }
    }

    public function render()
    {
        $orders = $this->baseQuery()->latest()->paginate($this->perPage);

        $selected = $this->selectedId
            ? Order::with(['customer', 'b2bClient', 'items', 'statusHistories.user', 'assignee'])->find($this->selectedId)
            : null;

        return view('livewire.orders.index', [
            'orders' => $orders,
            'selected' => $selected,
            'statusCards' => $this->statusCards(),
            'totalOrders' => $this->applyScope(Order::query())->count(),
            'statuses' => $this->b2bScope ? OrderStatus::b2bOptions() : OrderStatus::retailOptions(),
            'paymentMethods' => PaymentMethod::options(),
            'sources' => OrderSource::options(),
            'couriers' => Order::whereNotNull('courier_name')->distinct()->orderBy('courier_name')->pluck('courier_name'),
            'sendCouriers' => $this->availableCouriers(),
        ])->layout('components.layouts.app', ['title' => 'Orders']);
    }
}
