<?php

namespace App\Livewire;

use App\Enums\OrderStatus;
use App\Models\B2bClient;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ProductVariant;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Dashboard extends Component
{
    /** Status rows for the "Order Status Overview" widget (label, count, %, bar colour). */
    private array $barColors = [
        'pending' => 'bg-slate-400',
        'no_response' => 'bg-amber-500',
        'follow_up_01' => 'bg-indigo-400',
        'follow_up_02' => 'bg-indigo-500',
        'follow_up_03' => 'bg-indigo-600',
        'hold' => 'bg-orange-500',
        'cancel' => 'bg-red-500',
        'ready_to_ship' => 'bg-cyan-500',
        'shipped' => 'bg-blue-500',
        'delivered' => 'bg-green-500',
        'partially_delivered' => 'bg-teal-500',
        'return' => 'bg-rose-500',
        'exchange' => 'bg-purple-500',
    ];

    public function render()
    {
        return view('livewire.dashboard', [
            'currency' => auth()->user()->company?->currency ?? 'BDT',
            'kpis' => $this->kpis(),
            'statusRows' => $this->statusRows(),
            'totalOrders' => Order::count(),
            'chart' => $this->salesChart(),
            'followup' => $this->followUpSummary(),
            'customers' => $this->customerInsights(),
            'topProducts' => $this->topProducts(),
            'courier' => $this->courierOverview(),
            'activities' => $this->recentActivities(),
            'inventoryAlerts' => $this->inventoryAlerts(),
            'b2bReorder' => $this->b2bReorder(),
        ])->layout('components.layouts.app', ['title' => 'Dashboard']);
    }

    private function kpis(): array
    {
        $monthStart = Carbon::now()->startOfMonth();
        $lastMonthStart = (clone $monthStart)->subMonth();

        $thisMonthSales = (float) Order::status(OrderStatus::Delivered)
            ->where('delivery_date', '>=', $monthStart)->sum('final_collected_amount');
        $lastMonthSales = (float) Order::status(OrderStatus::Delivered)
            ->whereBetween('delivery_date', [$lastMonthStart, $monthStart])->sum('final_collected_amount');

        $todayOrders = Order::whereDate('created_at', Carbon::today())->count();
        $yesterdayOrders = Order::whereDate('created_at', Carbon::yesterday())->count();

        $pendingShipments = Order::whereIn('status', [OrderStatus::ReadyToShip->value, OrderStatus::Shipped->value])->count();
        $codPending = (float) Order::status(OrderStatus::Shipped)->sum('total');

        return [
            'total_sales' => $thisMonthSales,
            'total_sales_delta' => $this->delta($thisMonthSales, $lastMonthSales),
            'orders_today' => $todayOrders,
            'orders_today_delta' => $this->delta($todayOrders, $yesterdayOrders),
            'net_profit' => $this->netProfit($monthStart),
            'low_stock' => $this->lowStockCount(),
            'pending_shipments' => $pendingShipments,
            'cod_pending' => $codPending,
        ];
    }

    /** Net profit this month = delivered revenue − COGS − delivery charges. */
    private function netProfit(Carbon $monthStart): float
    {
        $delivered = Order::status(OrderStatus::Delivered)->where('delivery_date', '>=', $monthStart);

        $revenue = (float) (clone $delivered)->sum('final_collected_amount');
        $deliveryCost = (float) (clone $delivered)->sum('delivery_charge');

        $orderIds = (clone $delivered)->pluck('id');
        $cogs = (float) OrderItem::whereIn('order_id', $orderIds)
            ->selectRaw('SUM(quantity * cost_price) as c')->value('c');

        return round($revenue - $cogs - $deliveryCost, 2);
    }

    /** Low stock is tracked per variant (SKU) so size-wise shortages surface. */
    private function lowVariants()
    {
        return ProductVariant::query()
            ->with('product')
            ->withSum('stocks as stock_total', 'quantity')
            ->get()
            ->filter(fn ($v) => (int) ($v->stock_total ?? 0) <= ($v->product->low_stock_threshold ?? 5));
    }

    private function lowStockCount(): int
    {
        return $this->lowVariants()->count();
    }

    private function inventoryAlerts(): array
    {
        return $this->lowVariants()
            ->sortBy('stock_total')
            ->take(6)
            ->map(fn ($v) => [
                'name' => $v->product->name.' — '.$v->label(),
                'sku' => $v->sku,
                'stock' => (int) ($v->stock_total ?? 0),
                'out' => (int) ($v->stock_total ?? 0) <= 0,
            ])->values()->all();
    }

    private function b2bReorder(): array
    {
        return B2bClient::query()
            ->whereHas('orders')
            ->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', Carbon::now()->subDays(30)))
            ->withMax('orders as last_order_at', 'created_at')
            ->orderBy('last_order_at')
            ->limit(6)
            ->get()
            ->map(fn ($c) => [
                'name' => $c->company_name,
                'days' => $c->last_order_at ? (int) Carbon::parse($c->last_order_at)->diffInDays(now()) : null,
            ])->all();
    }

    /** Percentage change, or null when the baseline is zero. */
    private function delta(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }

    private function statusRows(): array
    {
        $counts = Order::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');
        $total = max(1, $counts->sum());

        return collect(OrderStatus::cases())->map(function (OrderStatus $s) use ($counts, $total) {
            $count = (int) ($counts[$s->value] ?? 0);

            return [
                'label' => $s->label(),
                'count' => $count,
                'pct' => round($count / $total * 100),
                'color' => $this->barColors[$s->value] ?? 'bg-slate-400',
            ];
        })->all();
    }

    /** 30-day revenue (area) + order count (line) as pre-computed SVG paths. */
    private function salesChart(): array
    {
        $days = 30;
        $start = Carbon::today()->subDays($days - 1);

        $revenue = Order::status(OrderStatus::Delivered)
            ->where('delivery_date', '>=', $start)
            ->selectRaw('DATE(delivery_date) as d, SUM(final_collected_amount) as v')
            ->groupBy('d')->pluck('v', 'd');

        $orders = Order::where('created_at', '>=', $start)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as v')
            ->groupBy('d')->pluck('v', 'd');

        $revSeries = [];
        $ordSeries = [];
        $labels = [];
        for ($i = 0; $i < $days; $i++) {
            $date = (clone $start)->addDays($i)->toDateString();
            $revSeries[] = (float) ($revenue[$date] ?? 0);
            $ordSeries[] = (int) ($orders[$date] ?? 0);
            $labels[] = $date;
        }

        $w = 720;
        $h = 240;
        $padX = 8;
        $padTop = 10;
        $padBottom = 24;
        $innerW = $w - $padX * 2;
        $innerH = $h - $padTop - $padBottom;
        $maxRev = max(1, max($revSeries));
        $maxOrd = max(1, max($ordSeries));
        $n = $days;

        $x = fn ($i) => $padX + ($n <= 1 ? 0 : $i / ($n - 1) * $innerW);
        $yRev = fn ($v) => $padTop + $innerH - ($v / $maxRev) * $innerH;
        $yOrd = fn ($v) => $padTop + $innerH - ($v / $maxOrd) * $innerH;

        $revPoints = [];
        $ordPoints = [];
        foreach ($revSeries as $i => $v) {
            $revPoints[] = round($x($i), 1).','.round($yRev($v), 1);
            $ordPoints[] = round($x($i), 1).','.round($yOrd($ordSeries[$i]), 1);
        }

        $revLine = 'M'.implode(' L', $revPoints);
        $revArea = $revLine.' L'.round($x($n - 1), 1).','.($padTop + $innerH).' L'.round($x(0), 1).','.($padTop + $innerH).' Z';
        $ordLine = 'M'.implode(' L', $ordPoints);

        return [
            'w' => $w, 'h' => $h,
            'revArea' => $revArea, 'revLine' => $revLine, 'ordLine' => $ordLine,
            'maxRev' => $maxRev, 'maxOrd' => $maxOrd,
            'totalRevenue' => array_sum($revSeries),
            'totalOrders' => array_sum($ordSeries),
            'firstLabel' => Carbon::parse($labels[0])->format('M j'),
            'midLabel' => Carbon::parse($labels[(int) ($n / 2)])->format('M j'),
            'lastLabel' => Carbon::parse($labels[$n - 1])->format('M j'),
        ];
    }

    private function followUpSummary(): array
    {
        $active = collect(OrderStatus::followUpStatuses())->map->value->all();
        $c = fn (OrderStatus $s) => Order::status($s)->count();

        return [
            'pending_calls' => Order::whereIn('status', $active)->whereDate('next_follow_up_at', Carbon::today())->count(),
            'no_response' => $c(OrderStatus::NoResponse),
            'follow_up_01' => $c(OrderStatus::FollowUp01),
            'follow_up_02' => $c(OrderStatus::FollowUp02),
            'follow_up_03' => $c(OrderStatus::FollowUp03),
            'hold' => $c(OrderStatus::Hold),
            'today' => Order::whereIn('status', $active)->whereDate('next_follow_up_at', Carbon::today())->count(),
            'overdue' => Order::whereIn('status', $active)->whereNotNull('next_follow_up_at')->where('next_follow_up_at', '<', Carbon::today())->count(),
        ];
    }

    private function customerInsights(): array
    {
        $monthStart = Carbon::now()->startOfMonth();

        $new = Customer::where('created_at', '>=', $monthStart)->count();
        $returning = Customer::has('orders', '>=', 2)->count();
        $inactive = Customer::whereHas('orders', fn ($q) => $q->whereBetween('created_at', [Carbon::now()->subDays(90), Carbon::now()->subDays(30)]))
            ->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', Carbon::now()->subDays(30)))
            ->count();
        $lost = Customer::whereHas('orders')
            ->whereDoesntHave('orders', fn ($q) => $q->where('created_at', '>=', Carbon::now()->subDays(90)))
            ->count();

        return [
            ['label' => 'New Customers', 'value' => $new, 'tone' => 'up'],
            ['label' => 'Returning Customers', 'value' => $returning, 'tone' => 'up'],
            ['label' => 'Inactive Customers', 'value' => $inactive, 'tone' => 'down'],
            ['label' => 'Lost Customers', 'value' => $lost, 'tone' => 'down'],
        ];
    }

    private function topProducts(): array
    {
        return OrderItem::query()
            ->selectRaw('product_name, SUM(quantity) as pcs')
            ->groupBy('product_name')
            ->orderByDesc('pcs')
            ->limit(5)
            ->get()
            ->map(fn ($row) => ['name' => $row->product_name, 'pcs' => (int) $row->pcs])
            ->all();
    }

    private function courierOverview(): array
    {
        return Order::query()
            ->whereNotNull('courier_name')
            ->selectRaw('courier_name, COUNT(*) as shipments, SUM(final_collected_amount) as collected')
            ->groupBy('courier_name')
            ->orderByDesc('shipments')
            ->get()
            ->map(fn ($row) => [
                'name' => $row->courier_name,
                'shipments' => (int) $row->shipments,
                'collected' => (float) $row->collected,
            ])->all();
    }

    private function recentActivities(): array
    {
        return OrderStatusHistory::query()
            ->with(['order', 'user'])
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn (OrderStatusHistory $h) => [
                'order' => $h->order?->order_number ?? '—',
                'status' => $h->to_status?->label() ?? '—',
                'color' => $h->to_status?->color() ?? 'bg-slate-100 text-slate-600',
                'who' => $h->user?->name,
                'when' => $h->created_at->diffForHumans(),
            ])->all();
    }
}
