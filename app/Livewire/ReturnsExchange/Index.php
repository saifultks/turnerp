<?php

namespace App\Livewire\ReturnsExchange;

use App\Enums\RmaStatus;
use App\Models\Exchange;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\ReturnReason;
use App\Models\ReturnRequest;
use App\Models\Warehouse;
use App\Services\StockManager;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url]
    public string $tab = 'all'; // all | returns | exchanges | refunds

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $statusFilter = '';

    #[Url]
    public string $reasonFilter = '';

    #[Url]
    public int $perPage = 10;

    // Detail drawer
    public ?string $selType = null;   // return | exchange

    public ?int $selId = null;

    public string $noteBody = '';

    // Create modal
    public bool $showCreate = false;

    public string $newType = 'return';

    public ?int $cOrderId = null;

    public ?int $cVariantId = null;        // return item / exchange old item

    public ?int $cNewVariantId = null;     // exchange new item

    public string $cQty = '1';

    public string $cReason = '';

    public ?string $cCondition = null;

    public string $cRefund = '';

    public bool $cRestock = true;

    public string $cAdjustment = '';

    public function mount(): void
    {
        $this->authorize('returns.view');
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab;
        $this->resetPage();
    }

    public function updating($name): void
    {
        if (in_array($name, ['search', 'statusFilter', 'reasonFilter', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'reasonFilter']);
        $this->resetPage();
    }

    public function kpis(): array
    {
        $rCounts = ReturnRequest::query()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $eCounts = Exchange::query()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $by = fn (string $s) => (int) ($rCounts[$s] ?? 0) + (int) ($eCounts[$s] ?? 0);
        $total = $rCounts->sum() + $eCounts->sum();

        return [
            'total' => $total,
            'pending' => $by('requested'),
            'approved' => $by('approved'),
            'completed' => $by('completed'),
            'rejected' => $by('rejected'),
            'pct' => fn ($n) => $total ? round($n / $total * 100, 1) : 0,
        ];
    }

    public function tabCounts(): array
    {
        return [
            'all' => ReturnRequest::count() + Exchange::count(),
            'returns' => ReturnRequest::count(),
            'exchanges' => Exchange::count(),
            'refunds' => ReturnRequest::where('status', RmaStatus::Completed->value)->where('refund_amount', '>', 0)->count(),
        ];
    }

    /** Normalise returns + exchanges into a single sortable/filterable list. */
    private function rows()
    {
        $returns = collect();
        $exchanges = collect();

        if (in_array($this->tab, ['all', 'returns', 'refunds'], true)) {
            $returns = ReturnRequest::with(['order.customer', 'variant.product'])
                ->when($this->tab === 'refunds', fn ($q) => $q->where('status', RmaStatus::Completed->value)->where('refund_amount', '>', 0))
                ->get()->map(fn ($r) => [
                    'kind' => 'return', 'id' => $r->id, 'model' => $r, 'code' => $r->code,
                    'order' => $r->order, 'reason' => $r->reason, 'status' => $r->status,
                    'items' => $r->variant ? $r->variant->product->name.' ('.$r->variant->label().')' : '—',
                    'qty' => $r->quantity, 'created_at' => $r->created_at,
                ]);
        }

        if (in_array($this->tab, ['all', 'exchanges'], true)) {
            $exchanges = Exchange::with(['order.customer', 'oldVariant.product', 'newVariant.product'])
                ->get()->map(fn ($e) => [
                    'kind' => 'exchange', 'id' => $e->id, 'model' => $e, 'code' => $e->code,
                    'order' => $e->order, 'reason' => $e->reason, 'status' => $e->status,
                    'items' => $e->oldVariant ? $e->oldVariant->product->name.' ('.$e->oldVariant->label().')' : '—',
                    'qty' => $e->quantity, 'created_at' => $e->created_at,
                ]);
        }

        return $returns->concat($exchanges)
            ->when($this->statusFilter, fn ($c) => $c->where('status.value', $this->statusFilter))
            ->when($this->reasonFilter, fn ($c) => $c->where('reason', $this->reasonFilter))
            ->when($this->search, fn ($c) => $c->filter(function ($r) {
                $s = strtolower($this->search);

                return str_contains(strtolower((string) $r['code']), $s)
                    || str_contains(strtolower((string) $r['order']?->order_number), $s)
                    || str_contains(strtolower((string) ($r['order']?->customer?->name ?? $r['order']?->shipping_name)), $s);
            }))
            ->sortByDesc('created_at')->values();
    }

    // --- Drawer ---

    public function selectRequest(string $type, int $id): void
    {
        $this->selType = $type;
        $this->selId = $id;
        $this->noteBody = '';
    }

    public function closeDrawer(): void
    {
        $this->selType = null;
        $this->selId = null;
    }

    private function selectedModel()
    {
        if (! $this->selId) {
            return null;
        }

        return $this->selType === 'exchange'
            ? Exchange::with(['order.customer', 'oldVariant.product', 'newVariant.product', 'events.user'])->find($this->selId)
            : ReturnRequest::with(['order.customer', 'variant.product', 'events.user'])->find($this->selId);
    }

    public function addNote(): void
    {
        $this->authorize('returns.manage');
        $this->validate(['noteBody' => 'required|string|max:2000']);
        $model = $this->selectedModel();
        $model->events()->create(['company_id' => $model->company_id, 'type' => 'note', 'body' => $this->noteBody, 'user_id' => auth()->id()]);
        $this->noteBody = '';
        session()->flash('saved', 'Note added.');
    }

    // --- Workflow ---

    public function setReturnStatus(int $id, string $status, StockManager $stock): void
    {
        $this->authorize('returns.manage');
        $target = RmaStatus::tryFrom($status);
        $return = ReturnRequest::findOrFail($id);

        if ($target === RmaStatus::Completed && $return->status !== RmaStatus::Completed
            && $return->restock && $return->product_variant_id && ($wh = Warehouse::default())) {
            $stock->stockIn(ProductVariant::find($return->product_variant_id), $wh, $return->quantity, "Return #{$return->id} restock");
        }

        $return->update(['status' => $target]);
        $return->events()->create(['company_id' => $return->company_id, 'type' => 'status', 'status' => $target->value, 'user_id' => auth()->id()]);
        session()->flash('saved', "Return marked {$target->label()}.");
    }

    public function setExchangeStatus(int $id, string $status, StockManager $stock): void
    {
        $this->authorize('returns.manage');
        $target = RmaStatus::tryFrom($status);
        $exchange = Exchange::findOrFail($id);

        if ($target === RmaStatus::Completed && $exchange->status !== RmaStatus::Completed && ($wh = Warehouse::default())) {
            if ($exchange->old_variant_id) {
                $stock->stockIn(ProductVariant::find($exchange->old_variant_id), $wh, $exchange->quantity, "Exchange #{$exchange->id} return");
            }
            if ($exchange->new_variant_id) {
                $stock->stockOut(ProductVariant::find($exchange->new_variant_id), $wh, $exchange->quantity, "Exchange #{$exchange->id} dispatch");
            }
        }

        $exchange->update(['status' => $target]);
        $exchange->events()->create(['company_id' => $exchange->company_id, 'type' => 'status', 'status' => $target->value, 'user_id' => auth()->id()]);
        session()->flash('saved', "Exchange marked {$target->label()}.");
    }

    /** Drawer button: advance the selected request. */
    public function advanceStatus(string $status, StockManager $stock): void
    {
        if ($this->selType === 'exchange') {
            $this->setExchangeStatus($this->selId, $status, $stock);
        } else {
            $this->setReturnStatus($this->selId, $status, $stock);
        }
    }

    // --- Create ---

    public function openCreate(): void
    {
        $this->authorize('returns.manage');
        $this->reset(['cOrderId', 'cVariantId', 'cNewVariantId', 'cQty', 'cReason', 'cCondition', 'cRefund', 'cAdjustment']);
        $this->newType = 'return';
        $this->cQty = '1';
        $this->cRestock = true;
        $this->showCreate = true;
    }

    public function saveCreate(): void
    {
        $this->authorize('returns.manage');
        $this->validate([
            'cOrderId' => 'required|exists:orders,id',
            'cQty' => 'required|integer|min:1',
            'cVariantId' => 'nullable|exists:product_variants,id',
            'cNewVariantId' => 'nullable|exists:product_variants,id',
        ]);

        if ($this->newType === 'exchange') {
            $e = Exchange::create([
                'order_id' => $this->cOrderId, 'old_variant_id' => $this->cVariantId, 'new_variant_id' => $this->cNewVariantId,
                'quantity' => $this->cQty, 'reason' => $this->cReason ?: null, 'adjustment_amount' => $this->cAdjustment ?: 0,
                'status' => RmaStatus::Requested, 'user_id' => auth()->id(),
            ]);
            $e->events()->create(['company_id' => $e->company_id, 'type' => 'status', 'status' => 'requested', 'user_id' => auth()->id()]);
        } else {
            $r = ReturnRequest::create([
                'order_id' => $this->cOrderId, 'product_variant_id' => $this->cVariantId, 'quantity' => $this->cQty,
                'reason' => $this->cReason ?: null, 'product_condition' => $this->cCondition ?: null,
                'refund_amount' => $this->cRefund ?: 0, 'restock' => $this->cRestock,
                'status' => RmaStatus::Requested, 'user_id' => auth()->id(),
            ]);
            $r->events()->create(['company_id' => $r->company_id, 'type' => 'status', 'status' => 'requested', 'user_id' => auth()->id()]);
        }

        $this->showCreate = false;
        session()->flash('saved', ucfirst($this->newType).' request created.');
    }

    public function export()
    {
        $rows = $this->rows();

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Request', 'Type', 'Order', 'Customer', 'Items', 'Reason', 'Status', 'Requested On']);
            foreach ($rows as $r) {
                fputcsv($h, [$r['code'], $r['kind'], $r['order']?->order_number, $r['order']?->customer?->name ?? $r['order']?->shipping_name, $r['items'], $r['reason'], $r['status']->label(), $r['created_at']->format('Y-m-d H:i')]);
            }
            fclose($h);
        }, 'rma-'.now()->format('Ymd-His').'.csv');
    }

    public function render()
    {
        $rows = $this->rows();
        $page = $this->getPage();
        $paginated = new LengthAwarePaginator(
            $rows->forPage($page, $this->perPage)->values(),
            $rows->count(), $this->perPage, $page,
            ['path' => request()->url(), 'pageName' => 'page']
        );

        return view('livewire.returns-exchange.index', [
            'rows' => $paginated,
            'kpis' => $this->kpis(),
            'tabCounts' => $this->tabCounts(),
            'selected' => $this->selectedModel(),
            'statuses' => RmaStatus::options(),
            'reasons' => ReturnReason::where('is_active', true)->orderBy('name')->pluck('name'),
            'orders' => Order::latest()->limit(100)->get(),
            'variants' => ProductVariant::with('product')->whereHas('product')->get(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Returns & Exchange']);
    }
}
