<?php

namespace App\Livewire\FollowUps;

use App\Enums\FollowUpOutcome;
use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Services\OrderStatusManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Center extends Component
{
    use WithPagination;

    #[Url]
    public string $queue = 'today';

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $source = '';

    #[Url]
    public string $paymentMethod = '';

    #[Url]
    public string $courier = '';

    #[Url]
    public int $perPage = 10;

    /** @var array<int> */
    public array $selected = [];

    public bool $selectAll = false;

    // Detail drawer
    public ?int $selectedId = null;

    // Log-follow-up modal
    public bool $showModal = false;

    public ?int $orderId = null;

    public string $outcome = '';

    public string $call_note = '';

    public string $customer_response = '';

    public string $status_after = '';

    public ?string $next_follow_up_at = null;

    // Bulk update modal
    public bool $showBulkModal = false;

    public string $bulkStatus = '';

    public ?string $bulkNextFollowUp = null;

    /** When true, scope to B2B orders only; otherwise retail only. */
    public bool $b2bScope = false;

    public function mount(): void
    {
        $this->b2bScope = request()->routeIs('b2b.*');
        $this->authorize($this->b2bScope ? 'b2b.view' : 'followups.view');
    }

    protected function applyScope($query)
    {
        return $query->when(
            $this->b2bScope,
            fn ($q) => $q->whereNotNull('b2b_client_id'),
            fn ($q) => $q->whereNull('b2b_client_id'),
        );
    }

    protected function managePermission(): string
    {
        return $this->b2bScope ? 'b2b.manage' : 'followups.manage';
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'source', 'paymentMethod', 'courier', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function setQueue(string $queue): void
    {
        $this->queue = $queue;
        $this->selected = [];
        $this->selectAll = false;
        $this->resetPage();
    }

    /** The follow-up statuses an order can be sitting in. */
    private function activeStatuses(): array
    {
        return collect(OrderStatus::followUpStatuses())->map->value->all();
    }

    protected function applyQueue(Builder $query, string $queue): Builder
    {
        $active = $this->activeStatuses();

        return match ($queue) {
            'all' => $query->whereIn('status', $active),
            'today' => $query->whereIn('status', $active)->whereDate('next_follow_up_at', Carbon::today()),
            'overdue' => $query->whereIn('status', $active)->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<', Carbon::today()),
            default => $query->where('status', $queue),
        };
    }

    /** Counts for the KPI cards and the left stages panel. */
    public function stages(): array
    {
        $counts = $this->applyScope(Order::query())->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
        $active = $this->activeStatuses();
        $c = fn (OrderStatus $s) => (int) ($counts[$s->value] ?? 0);

        $today = $this->applyScope(Order::query())->whereIn('status', $active)->whereDate('next_follow_up_at', Carbon::today())->count();
        $overdue = $this->applyScope(Order::query())->whereIn('status', $active)->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<', Carbon::today())->count();

        return [
            'pending' => $c(OrderStatus::Pending),
            'no_response' => $c(OrderStatus::NoResponse),
            'follow_up_01' => $c(OrderStatus::FollowUp01),
            'follow_up_02' => $c(OrderStatus::FollowUp02),
            'follow_up_03' => $c(OrderStatus::FollowUp03),
            'hold' => $c(OrderStatus::Hold),
            'today' => $today,
            'overdue' => $overdue,
            'all' => collect($active)->sum(fn ($s) => (int) ($counts[$s] ?? 0)),
            'total' => max(1, $counts->sum()),
        ];
    }

    // --- Selection ---

    public function updatedSelectAll($value): void
    {
        $this->selected = $value
            ? $this->buildQuery()->pluck('id')->map(fn ($id) => (int) $id)->all()
            : [];
    }

    // --- Drawer ---

    public function selectOrder(int $id): void
    {
        $this->selectedId = $id;
    }

    public function closeDrawer(): void
    {
        $this->selectedId = null;
    }

    // --- Log follow-up ---

    public function openModal(int $orderId): void
    {
        $this->authorize($this->managePermission());
        $this->reset(['outcome', 'call_note', 'customer_response', 'status_after', 'next_follow_up_at']);
        $this->orderId = $orderId;
        $this->showModal = true;
    }

    public function logFollowUp(OrderStatusManager $manager): void
    {
        $this->authorize($this->managePermission());

        $this->validate([
            'outcome' => 'required|string',
            'call_note' => 'nullable|string',
            'customer_response' => 'nullable|string',
            'status_after' => 'nullable|string',
            'next_follow_up_at' => 'nullable|date',
        ]);

        $order = Order::findOrFail($this->orderId);

        $order->followUps()->create([
            'user_id' => auth()->id(),
            'outcome' => $this->outcome,
            'call_note' => $this->call_note ?: null,
            'customer_response' => $this->customer_response ?: null,
            'status_after' => $this->status_after ?: null,
            'next_follow_up_at' => $this->next_follow_up_at ?: null,
        ]);

        $order->last_contacted_at = now();
        $order->next_follow_up_at = $this->next_follow_up_at ?: null;
        $order->save();

        if ($this->status_after && ($target = OrderStatus::tryFrom($this->status_after))) {
            $manager->change($order, $target, ['note' => $this->call_note], auth()->user());
        }

        $this->showModal = false;
        session()->flash('saved', "Follow-up logged for {$order->order_number}.");
    }

    // --- Bulk update ---

    public function openBulk(): void
    {
        $this->authorize($this->managePermission());
        if (empty($this->selected)) {
            session()->flash('info', 'Select one or more orders first.');

            return;
        }
        $this->reset(['bulkStatus', 'bulkNextFollowUp']);
        $this->showBulkModal = true;
    }

    public function applyBulk(OrderStatusManager $manager): void
    {
        $this->authorize($this->managePermission());
        $this->validate([
            'bulkStatus' => 'nullable|string',
            'bulkNextFollowUp' => 'nullable|date',
        ]);

        $orders = Order::whereIn('id', $this->selected)->get();
        foreach ($orders as $order) {
            if ($this->bulkNextFollowUp) {
                $order->next_follow_up_at = $this->bulkNextFollowUp;
                $order->save();
            }
            if ($this->bulkStatus && ($target = OrderStatus::tryFrom($this->bulkStatus))) {
                $manager->change($order, $target, ['note' => 'Bulk update'], auth()->user());
            }
        }

        $this->showBulkModal = false;
        $this->selected = [];
        $this->selectAll = false;
        session()->flash('saved', count($orders).' orders updated.');
    }

    // --- Quick actions ---

    public function quickAction(string $type): void
    {
        $labels = ['sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'autocall' => 'Auto Call'];
        session()->flash('info', "Connect a provider in Settings → API Integration to enable bulk {$labels[$type]}. Per-order {$labels[$type]} works from the action buttons.");
    }

    public function export()
    {
        $orders = $this->buildQuery()->with('customer')->get();

        return response()->streamDownload(function () use ($orders) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Order', 'Customer', 'Phone', 'Stage', 'Next Follow-up', 'Source']);
            foreach ($orders as $o) {
                fputcsv($h, [
                    $o->order_number,
                    $o->customer?->name ?? $o->shipping_name,
                    $o->customer?->phone ?? $o->shipping_phone,
                    $o->status->label(),
                    $o->next_follow_up_at?->format('Y-m-d H:i'),
                    $o->source?->label(),
                ]);
            }
            fclose($h);
        }, 'follow-ups-'.now()->format('Ymd-His').'.csv');
    }

    public function startFollowUp(): void
    {
        $first = $this->buildQuery()->orderBy('next_follow_up_at')->first();
        if ($first) {
            $this->selectedId = $first->id;
        } else {
            session()->flash('info', 'No orders in this queue.');
        }
    }

    /** Shared filtered query (without pagination) for the current queue + filters. */
    protected function buildQuery(): Builder
    {
        return $this->applyScope(Order::query())
            ->tap(fn ($q) => $this->applyQueue($q, $this->queue))
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q
                ->where('order_number', 'like', "%{$this->search}%")
                ->orWhere('shipping_name', 'like', "%{$this->search}%")
                ->orWhere('shipping_phone', 'like', "%{$this->search}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%"))))
            ->when($this->source, fn ($q) => $q->where('source', $this->source))
            ->when($this->paymentMethod, fn ($q) => $q->where('payment_method', $this->paymentMethod))
            ->when($this->courier, fn ($q) => $q->where('courier_name', $this->courier))
            ->orderByRaw('next_follow_up_at is null, next_follow_up_at asc');
    }

    public function render()
    {
        $orders = $this->buildQuery()
            ->with(['customer', 'b2bClient', 'latestFollowUp.user'])
            ->paginate($this->perPage);

        $selectedOrder = $this->selectedId
            ? Order::with(['customer', 'b2bClient', 'items', 'assignee', 'followUps.user', 'statusHistories.user'])->find($this->selectedId)
            : null;

        return view('livewire.follow-ups.center', [
            'orders' => $orders,
            'selectedOrder' => $selectedOrder,
            'stages' => $this->stages(),
            'todayCount' => $this->stages()['today'],
            'statuses' => OrderStatus::options(),
            'followUpStatuses' => collect(OrderStatus::followUpStatuses())
                ->mapWithKeys(fn ($s) => [$s->value => $s->label()])
                ->merge([OrderStatus::ReadyToShip->value => OrderStatus::ReadyToShip->label()])
                ->merge([OrderStatus::Cancel->value => OrderStatus::Cancel->label()])
                ->all(),
            'outcomes' => FollowUpOutcome::options(),
            'sources' => OrderSource::options(),
            'paymentMethods' => PaymentMethod::options(),
            'couriers' => Order::whereNotNull('courier_name')->distinct()->orderBy('courier_name')->pluck('courier_name'),
        ])->layout('components.layouts.app', ['title' => 'Follow-up Center']);
    }
}
