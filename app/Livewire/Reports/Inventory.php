<?php

namespace App\Livewire\Reports;

use App\Models\ProductVariant;
use Livewire\Attributes\Url;
use Livewire\Component;

class Inventory extends Component
{
    #[Url]
    public string $filter = 'all'; // all | low | out

    public function mount(): void
    {
        $this->authorize('reports.view');
    }

    private function rows()
    {
        return ProductVariant::query()
            ->with('product')
            ->whereHas('product')
            ->withSum('stocks as stock_total', 'quantity')
            ->get()
            ->map(function ($v) {
                $qty = (int) ($v->stock_total ?? 0);
                $threshold = $v->product->low_stock_threshold ?? 5;
                $state = $qty <= 0 ? 'out' : ($qty <= $threshold ? 'low' : 'in');

                return [
                    'product' => $v->product->name,
                    'variant' => $v->label(),
                    'sku' => $v->sku,
                    'qty' => $qty,
                    'value' => $qty * (float) $v->product->cost_price,
                    'state' => $state,
                ];
            })
            ->when($this->filter !== 'all', fn ($c) => $c->where('state', $this->filter))
            ->values();
    }

    public function export()
    {
        $rows = $this->rows();

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Product', 'Variant', 'SKU', 'Stock', 'Value', 'Status']);
            foreach ($rows as $r) {
                fputcsv($h, [$r['product'], $r['variant'], $r['sku'], $r['qty'], $r['value'], $r['state']]);
            }
            fclose($h);
        }, 'inventory-report-'.now()->format('Ymd').'.csv');
    }

    public function render()
    {
        $rows = $this->rows();

        return view('livewire.reports.inventory', [
            'rows' => $rows,
            'totalValue' => $rows->sum('value'),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Inventory Report']);
    }
}
