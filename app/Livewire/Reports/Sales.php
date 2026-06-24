<?php

namespace App\Livewire\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;

class Sales extends Component
{
    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public function mount(): void
    {
        $this->authorize('reports.view');
        $this->dateFrom = $this->dateFrom ?: now()->startOfMonth()->toDateString();
        $this->dateTo = $this->dateTo ?: now()->toDateString();
    }

    private function rows()
    {
        $placed = Order::query()
            ->whereBetween('created_at', [Carbon::parse($this->dateFrom)->startOfDay(), Carbon::parse($this->dateTo)->endOfDay()])
            ->selectRaw('DATE(created_at) as d, COUNT(*) as orders, SUM(total) as value')
            ->groupBy('d')->pluck('orders', 'd');

        $valueByDay = Order::query()
            ->whereBetween('created_at', [Carbon::parse($this->dateFrom)->startOfDay(), Carbon::parse($this->dateTo)->endOfDay()])
            ->selectRaw('DATE(created_at) as d, SUM(total) as value')->groupBy('d')->pluck('value', 'd');

        $revenue = Order::status(OrderStatus::Delivered)
            ->whereBetween('delivery_date', [$this->dateFrom, $this->dateTo])
            ->selectRaw('DATE(delivery_date) as d, SUM(final_collected_amount) as rev')->groupBy('d')->pluck('rev', 'd');

        $dates = collect();
        for ($d = Carbon::parse($this->dateFrom); $d->lte(Carbon::parse($this->dateTo)); $d->addDay()) {
            $key = $d->toDateString();
            $dates->push([
                'date' => $key,
                'orders' => (int) ($placed[$key] ?? 0),
                'order_value' => (float) ($valueByDay[$key] ?? 0),
                'revenue' => (float) ($revenue[$key] ?? 0),
            ]);
        }

        return $dates->reverse()->values();
    }

    public function export()
    {
        $rows = $this->rows();

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Date', 'Orders', 'Order Value', 'Delivered Revenue']);
            foreach ($rows as $r) {
                fputcsv($h, [$r['date'], $r['orders'], $r['order_value'], $r['revenue']]);
            }
            fclose($h);
        }, 'sales-report-'.now()->format('Ymd').'.csv');
    }

    public function render()
    {
        $rows = $this->rows();

        return view('livewire.reports.sales', [
            'rows' => $rows,
            'totals' => [
                'orders' => $rows->sum('orders'),
                'order_value' => $rows->sum('order_value'),
                'revenue' => $rows->sum('revenue'),
            ],
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Sales Report']);
    }
}
