<?php

namespace App\Livewire\Reports;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ReturnRequest;
use App\Models\SavedReport;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    // Schedule modal
    public bool $showSchedule = false;

    public string $schType = 'sales';

    public string $schFrequency = 'weekly';

    public string $schFormat = 'pdf';

    public ?string $schEmail = null;

    public function mount(): void
    {
        $this->authorize('reports.view');
        $this->dateFrom = $this->dateFrom ?: now()->subDays(7)->toDateString();
        $this->dateTo = $this->dateTo ?: now()->toDateString();
    }

    private function range(): array
    {
        return [Carbon::parse($this->dateFrom)->startOfDay(), Carbon::parse($this->dateTo)->endOfDay()];
    }

    private function delta(float $cur, float $prev): ?float
    {
        return $prev > 0 ? round(($cur - $prev) / $prev * 100, 1) : null;
    }

    public function kpis(): array
    {
        [$from, $to] = $this->range();
        $days = max(1, $from->diffInDays($to) + 1);
        $pFrom = (clone $from)->subDays($days);
        $pTo = (clone $from)->subSecond();

        $salesIn = fn ($a, $b) => (float) Order::status(OrderStatus::Delivered)->whereBetween('delivery_date', [$a, $b])->sum('final_collected_amount');
        $ordersIn = fn ($a, $b) => Order::whereBetween('created_at', [$a, $b])->count();
        $custIn = fn ($a, $b) => Customer::whereBetween('created_at', [$a, $b])->count();
        $retIn = fn ($a, $b) => ReturnRequest::whereBetween('created_at', [$a, $b])->count();

        $sales = $salesIn($from, $to);
        $orders = $ordersIn($from, $to);
        $cust = $custIn($from, $to);
        $ret = $retIn($from, $to);

        return [
            'sales' => $sales, 'sales_delta' => $this->delta($sales, $salesIn($pFrom, $pTo)),
            'orders' => $orders, 'orders_delta' => $this->delta($orders, $ordersIn($pFrom, $pTo)),
            'revenue' => $sales, 'revenue_delta' => $this->delta($sales, $salesIn($pFrom, $pTo)),
            'customers' => $cust, 'customers_delta' => $this->delta($cust, $custIn($pFrom, $pTo)),
            'returns' => $ret, 'returns_delta' => $this->delta($ret, $retIn($pFrom, $pTo)),
        ];
    }

    /** Build SVG donut slices (r=54, circumference≈339.29). */
    private function donut(array $data): array
    {
        $c = 2 * M_PI * 54;
        $total = max(1, array_sum(array_column($data, 'value')));
        $prev = 0;
        $slices = [];
        foreach ($data as $d) {
            $pct = $d['value'] / $total * 100;
            $seg = $pct / 100 * $c;
            $slices[] = [
                'label' => $d['label'], 'value' => $d['value'], 'color' => $d['color'],
                'pct' => round($pct, 1), 'dash' => round($seg, 2), 'gap' => round($c - $seg, 2), 'offset' => round(-$prev, 2),
            ];
            $prev += $seg;
        }

        return ['slices' => $slices, 'total' => $total, 'circ' => round($c, 2)];
    }

    private function ordersByStatus(): array
    {
        [$from, $to] = $this->range();
        $counts = Order::whereBetween('created_at', [$from, $to])->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $g = fn (array $keys) => collect($keys)->sum(fn ($k) => (int) ($counts[$k] ?? 0));

        return $this->donut([
            ['label' => 'Delivered', 'value' => $g(['delivered']), 'color' => '#22c55e'],
            ['label' => 'Processing', 'value' => $g(['ready_to_ship', 'in_packing', 'order_placed']), 'color' => '#8b5cf6'],
            ['label' => 'Shipped', 'value' => $g(['shipped']), 'color' => '#3b82f6'],
            ['label' => 'Pending', 'value' => $g(['pending', 'no_response', 'follow_up_01', 'follow_up_02', 'follow_up_03', 'hold']), 'color' => '#f59e0b'],
            ['label' => 'Cancelled', 'value' => $g(['cancel', 'return', 'exchange', 'partially_delivered']), 'color' => '#ef4444'],
        ]);
    }

    private function salesByChannel(): array
    {
        [$from, $to] = $this->range();
        $rows = Order::whereBetween('created_at', [$from, $to])->get(['source', 'total', 'b2b_client_id']);

        $web = 0;
        $b2b = 0;
        $retail = 0;
        $other = 0;
        foreach ($rows as $r) {
            $v = (float) $r->total;
            if ($r->b2b_client_id || $r->source?->value === 'b2b_portal') {
                $b2b += $v;
            } elseif (in_array($r->source?->value, ['website', 'woocommerce', 'shopify'], true)) {
                $web += $v;
            } elseif (in_array($r->source?->value, ['pos', 'phone', 'manual'], true)) {
                $retail += $v;
            } else {
                $other += $v;
            }
        }

        return $this->donut([
            ['label' => 'Website', 'value' => $web, 'color' => '#3b82f6'],
            ['label' => 'B2B Clients', 'value' => $b2b, 'color' => '#22c55e'],
            ['label' => 'Retail Store', 'value' => $retail, 'color' => '#8b5cf6'],
            ['label' => 'Others', 'value' => $other, 'color' => '#f59e0b'],
        ]);
    }

    /** Daily delivered revenue for a date span → polyline points. */
    private function dailyRevenue(Carbon $start, int $days): array
    {
        $rev = Order::status(OrderStatus::Delivered)
            ->whereBetween('delivery_date', [$start, (clone $start)->addDays($days - 1)->endOfDay()])
            ->selectRaw('DATE(delivery_date) d, SUM(final_collected_amount) v')->groupBy('d')->pluck('v', 'd');
        $series = [];
        for ($i = 0; $i < $days; $i++) {
            $series[] = (float) ($rev[(clone $start)->addDays($i)->toDateString()] ?? 0);
        }

        return $series;
    }

    private function charts(): array
    {
        $w = 680;
        $h = 220;
        $thisWeek = $this->dailyRevenue(now()->subDays(6)->startOfDay(), 7);
        $lastWeek = $this->dailyRevenue(now()->subDays(13)->startOfDay(), 7);
        $max = max(1, max(array_merge($thisWeek, $lastWeek)));
        $pts = function ($s) use ($w, $h, $max) {
            $n = count($s);

            return collect($s)->map(fn ($v, $i) => round(8 + $i / max(1, $n - 1) * ($w - 16), 1).','.round($h - 20 - $v / $max * ($h - 40), 1))->implode(' ');
        };

        // Revenue-by-day bars over the selected range (capped to ~10 days)
        [$from, $to] = $this->range();
        $days = (int) min(10, $from->diffInDays($to) + 1);
        $bars = $this->dailyRevenue((clone $to)->subDays($days - 1)->startOfDay(), $days);
        $bMax = max(1, max($bars));
        $count = count($bars);
        $barData = [];
        foreach ($bars as $i => $val) {
            $barData[] = ['label' => (clone $to)->subDays($count - 1 - $i)->format('M j'), 'value' => $val, 'h' => round($val / $bMax * 100, 1)];
        }

        return [
            'w' => $w, 'h' => $h,
            'thisWeek' => $pts($thisWeek), 'lastWeek' => $pts($lastWeek),
            'weekLabels' => collect(range(6, 0))->map(fn ($d) => now()->subDays($d)->format('M j'))->all(),
            'bars' => $barData,
        ];
    }

    private function topCities(): array
    {
        [$from, $to] = $this->range();

        return Order::whereBetween('created_at', [$from, $to])->whereNotNull('shipping_city')
            ->selectRaw('shipping_city city, COUNT(*) orders, SUM(total) revenue')
            ->groupBy('shipping_city')->orderByDesc('revenue')->limit(5)->get()->toArray();
    }

    private function topProducts(): array
    {
        [$from, $to] = $this->range();
        $orderIds = Order::whereBetween('created_at', [$from, $to])->pluck('id');

        return OrderItem::whereIn('order_id', $orderIds)
            ->selectRaw('product_name, SUM(quantity) qty, SUM(line_total) revenue')
            ->groupBy('product_name')->orderByDesc('qty')->limit(5)->get()->toArray();
    }

    public function scheduleReport(): void
    {
        $this->authorize('reports.view');
        $this->validate(['schType' => 'required', 'schFrequency' => 'required', 'schFormat' => 'required', 'schEmail' => 'nullable|email']);
        $next = match ($this->schFrequency) {
            'daily' => now()->addDay(), 'monthly' => now()->addMonth(), default => now()->addWeek(),
        };
        SavedReport::create([
            'name' => ucfirst($this->schType).' Report ('.$this->schFrequency.')',
            'type' => $this->schType, 'format' => $this->schFormat,
            'frequency' => $this->schFrequency, 'next_run' => $next->toDateString(),
            'email' => $this->schEmail, 'user_id' => auth()->id(),
        ]);
        $this->showSchedule = false;
        session()->flash('saved', 'Report scheduled '.$this->schFrequency.'.');
    }

    public function render()
    {
        return view('livewire.reports.index', [
            'kpis' => $this->kpis(),
            'ordersDonut' => $this->ordersByStatus(),
            'channelDonut' => $this->salesByChannel(),
            'charts' => $this->charts(),
            'cities' => $this->topCities(),
            'products' => $this->topProducts(),
            'recent' => SavedReport::whereNull('frequency')->latest()->limit(5)->get(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Reports']);
    }
}
