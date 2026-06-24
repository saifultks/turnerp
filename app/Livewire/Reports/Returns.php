<?php

namespace App\Livewire\Reports;

use App\Enums\RmaStatus;
use App\Models\Exchange;
use App\Models\ReturnRequest;
use Livewire\Component;

class Returns extends Component
{
    public function mount(): void
    {
        $this->authorize('reports.view');
    }

    public function export()
    {
        $reasons = $this->reasons();

        return response()->streamDownload(function () use ($reasons) {
            $h = fopen('php://output', 'w');
            fputcsv($h, ['Reason', 'Count']);
            foreach ($reasons as $r) {
                fputcsv($h, [$r['reason'], $r['count']]);
            }
            fclose($h);
        }, 'returns-report-'.now()->format('Ymd').'.csv');
    }

    private function reasons(): array
    {
        return ReturnRequest::query()
            ->selectRaw('COALESCE(reason, "Unspecified") reason, count(*) count')
            ->groupBy('reason')->orderByDesc('count')->get()
            ->map(fn ($r) => ['reason' => $r->reason, 'count' => (int) $r->count])->all();
    }

    public function render()
    {
        $byStatus = fn ($model) => $model::query()->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status');
        $rs = $byStatus(ReturnRequest::class);
        $es = $byStatus(Exchange::class);

        return view('livewire.reports.returns', [
            'reasons' => $this->reasons(),
            'statuses' => collect(RmaStatus::cases())->map(fn ($s) => [
                'label' => $s->label(),
                'returns' => (int) ($rs[$s->value] ?? 0),
                'exchanges' => (int) ($es[$s->value] ?? 0),
            ])->all(),
            'totalReturns' => ReturnRequest::count(),
            'totalExchanges' => Exchange::count(),
            'refunds' => (float) ReturnRequest::where('status', RmaStatus::Completed->value)->sum('refund_amount'),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Returns Report']);
    }
}
