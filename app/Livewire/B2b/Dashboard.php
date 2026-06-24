<?php

namespace App\Livewire\B2b;

use App\Enums\OrderStatus;
use App\Models\B2bClient;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Dashboard extends Component
{
    public function mount(): void
    {
        $this->authorize('b2b.view');
    }

    /** Base query for B2B orders only. */
    private function b2bOrders()
    {
        return Order::whereNotNull('b2b_client_id');
    }

    private function delta(float $cur, float $prev): ?float
    {
        return $prev > 0 ? round(($cur - $prev) / $prev * 100, 1) : null;
    }

    /** Mirrors the main dashboard's KPI cards, scoped to B2B data. */
    public function kpis(): array
    {
        $monthStart = Carbon::now()->startOfMonth();
        $lastMonthStart = (clone $monthStart)->subMonth();

        $thisMonthSales = (float) $this->b2bOrders()->where('status', OrderStatus::Delivered->value)->where('delivery_date', '>=', $monthStart)->sum('final_collected_amount');
        $lastMonthSales = (float) $this->b2bOrders()->where('status', OrderStatus::Delivered->value)->whereBetween('delivery_date', [$lastMonthStart, $monthStart])->sum('final_collected_amount');

        $todayOrders = (clone $this->b2bOrders())->whereDate('created_at', Carbon::today())->count();
        $yesterdayOrders = (clone $this->b2bOrders())->whereDate('created_at', Carbon::yesterday())->count();

        // Net profit (B2B delivered this month): revenue − COGS − delivery cost.
        $delivered = $this->b2bOrders()->where('status', OrderStatus::Delivered->value)->where('delivery_date', '>=', $monthStart);
        $revenue = (float) (clone $delivered)->sum('final_collected_amount');
        $deliveryCost = (float) (clone $delivered)->sum('delivery_charge');
        $cogs = (float) OrderItem::whereIn('order_id', (clone $delivered)->pluck('id'))->selectRaw('SUM(quantity * cost_price) c')->value('c');

        $lowStock = ProductVariant::query()->with('product')->withSum('stocks as stock_total', 'quantity')->get()
            ->filter(fn ($v) => (int) ($v->stock_total ?? 0) <= ($v->product->low_stock_threshold ?? 5))->count();

        return [
            'total_sales' => $thisMonthSales,
            'total_sales_delta' => $this->delta($thisMonthSales, $lastMonthSales),
            'orders_today' => $todayOrders,
            'orders_today_delta' => $this->delta($todayOrders, $yesterdayOrders),
            'net_profit' => round($revenue - $cogs - $deliveryCost, 2),
            'low_stock' => $lowStock,
            'pending_shipments' => (clone $this->b2bOrders())->whereIn('status', [OrderStatus::ReadyToShip->value, OrderStatus::Shipped->value])->count(),
            'cod_pending' => (float) $this->b2bOrders()->where('status', OrderStatus::Shipped->value)->sum('total'),
        ];
    }

    public function render()
    {
        return view('livewire.b2b.dashboard', [
            'kpis' => $this->kpis(),
            'recentOrders' => $this->b2bOrders()->with('b2bClient')->latest()->limit(8)->get(),
            'topClients' => B2bClient::query()
                ->withSum('deliveredOrders as purchase', 'final_collected_amount')
                ->withCount('orders')
                ->orderByDesc('purchase')->limit(6)->get(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'B2B']);
    }
}
