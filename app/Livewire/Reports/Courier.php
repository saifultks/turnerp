<?php

namespace App\Livewire\Reports;

use App\Enums\ShipmentStatus;
use App\Models\Courier as CourierModel;
use Livewire\Component;

class Courier extends Component
{
    public function mount(): void
    {
        $this->authorize('reports.view');
    }

    private function rows()
    {
        return CourierModel::query()
            ->withCount([
                'shipments',
                'shipments as delivered_count' => fn ($q) => $q->where('status', ShipmentStatus::Delivered->value),
                'shipments as transit_count' => fn ($q) => $q->where('status', ShipmentStatus::InTransit->value),
                'shipments as returned_count' => fn ($q) => $q->where('status', ShipmentStatus::Returned->value),
            ])
            ->withSum('shipments as collected', 'collected_amount')
            ->withSum('shipments as charges', 'courier_charge')
            ->orderBy('name')
            ->get();
    }

    public function export()
    {
        $rows = $this->rows();

        return response()->streamDownload(function () use ($rows) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Courier', 'Shipments', 'Delivered', 'In Transit', 'Returned', 'Collected', 'Charges']);
            foreach ($rows as $r) {
                fputcsv($h, [$r->name, $r->shipments_count, $r->delivered_count, $r->transit_count, $r->returned_count, $r->collected, $r->charges]);
            }
            fclose($h);
        }, 'courier-report-'.now()->format('Ymd').'.csv');
    }

    public function render()
    {
        return view('livewire.reports.courier', [
            'rows' => $this->rows(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Courier Report']);
    }
}
