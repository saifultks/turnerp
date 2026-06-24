<?php

namespace App\Livewire\Reports;

use App\Models\Customer;
use Livewire\Component;

class Customers extends Component
{
    public function mount(): void
    {
        $this->authorize('reports.view');
    }

    private function rows()
    {
        return Customer::query()
            ->withCount('orders')
            ->withSum('deliveredOrders as spent', 'final_collected_amount')
            ->withMax('orders as last_order', 'created_at')
            ->orderByDesc('spent')
            ->limit(100)
            ->get();
    }

    public function export()
    {
        $rows = $this->rows();

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Code', 'Name', 'Type', 'Orders', 'Total Spent', 'Last Order']);
            foreach ($rows as $c) {
                fputcsv($h, [$c->code, $c->name, $c->type, $c->orders_count, $c->spent, $c->last_order]);
            }
            fclose($h);
        }, 'customer-report-'.now()->format('Ymd').'.csv');
    }

    public function render()
    {
        return view('livewire.reports.customers', [
            'rows' => $this->rows(),
            'totals' => [
                'customers' => Customer::count(),
                'repeat' => Customer::has('orders', '>=', 2)->count(),
                'spent' => (float) Customer::query()->withSum('deliveredOrders as s', 'final_collected_amount')->get()->sum('s'),
            ],
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Customer Report']);
    }
}
