<?php

namespace App\Livewire\Reports;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SavedReport;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Custom extends Component
{
    public string $reportType = 'orders';

    public string $dateFrom = '';

    public string $dateTo = '';

    public bool $ran = false;

    public function mount(): void
    {
        $this->authorize('reports.view');
        $this->dateFrom = now()->subDays(30)->toDateString();
        $this->dateTo = now()->toDateString();
    }

    public function run(): void
    {
        $this->ran = true;
    }

    /** @return array{columns: array, rows: array} */
    private function build(): array
    {
        [$from, $to] = [Carbon::parse($this->dateFrom)->startOfDay(), Carbon::parse($this->dateTo)->endOfDay()];

        return match ($this->reportType) {
            'products' => [
                'columns' => ['Product', 'Qty Sold', 'Revenue'],
                'rows' => OrderItem::whereHas('order', fn ($q) => $q->whereBetween('created_at', [$from, $to]))
                    ->selectRaw('product_name, SUM(quantity) qty, SUM(line_total) rev')->groupBy('product_name')->orderByDesc('qty')->get()
                    ->map(fn ($r) => [$r->product_name, (int) $r->qty, number_format((float) $r->rev, 0)])->all(),
            ],
            'customers' => [
                'columns' => ['Name', 'Phone', 'Orders', 'Total Spent'],
                'rows' => Customer::withCount('orders')->withSum('deliveredOrders as spent', 'final_collected_amount')
                    ->orderByDesc('spent')->limit(200)->get()
                    ->map(fn ($c) => [$c->name, $c->phone, $c->orders_count, number_format((float) ($c->spent ?? 0), 0)])->all(),
            ],
            default => [
                'columns' => ['Order', 'Customer', 'Status', 'Total', 'Date'],
                'rows' => Order::with('customer')->whereBetween('created_at', [$from, $to])->latest()->limit(500)->get()
                    ->map(fn ($o) => [$o->order_number, $o->customer?->name ?? $o->shipping_name, $o->status->label(), number_format((float) $o->total, 0), $o->created_at->format('Y-m-d')])->all(),
            ],
        };
    }

    public function export()
    {
        $data = $this->build();
        SavedReport::create([
            'name' => 'Custom '.ucfirst($this->reportType).' Report',
            'type' => 'custom', 'format' => 'csv',
            'params' => ['report' => $this->reportType, 'from' => $this->dateFrom, 'to' => $this->dateTo],
            'user_id' => auth()->id(),
        ]);

        return response()->streamDownload(function () use ($data) {
            $h = fopen('php://output', 'w');
            fputcsv($h, $data['columns']);
            foreach ($data['rows'] as $row) {
                fputcsv($h, $row);
            }
            fclose($h);
        }, 'custom-'.$this->reportType.'-'.now()->format('Ymd').'.csv');
    }

    public function render()
    {
        return view('livewire.reports.custom', [
            'data' => $this->ran ? $this->build() : null,
        ])->layout('components.layouts.app', ['title' => 'Custom Report']);
    }
}
