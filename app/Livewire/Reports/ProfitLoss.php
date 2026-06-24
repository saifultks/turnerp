<?php

namespace App\Livewire\Reports;

use App\Enums\OrderStatus;
use App\Enums\TransactionType;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use Livewire\Attributes\Url;
use Livewire\Component;

class ProfitLoss extends Component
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

    public function data(): array
    {
        $deliveredIds = Order::status(OrderStatus::Delivered)
            ->whereBetween('delivery_date', [$this->dateFrom, $this->dateTo])->pluck('id');

        $revenue = (float) Order::whereIn('id', $deliveredIds)->sum('final_collected_amount');
        $cogs = (float) OrderItem::whereIn('order_id', $deliveredIds)->selectRaw('SUM(quantity * cost_price) as c')->value('c');
        $deliveryCost = (float) Order::whereIn('id', $deliveredIds)->sum('delivery_charge');

        $expenseByCategory = Transaction::where('type', TransactionType::Expense->value)
            ->whereBetween('transaction_date', [$this->dateFrom, $this->dateTo])
            ->selectRaw('COALESCE(category, "Uncategorised") as category, SUM(amount) as total')
            ->groupBy('category')->orderByDesc('total')->get();

        $otherIncome = (float) Transaction::where('type', TransactionType::Income->value)
            ->whereBetween('transaction_date', [$this->dateFrom, $this->dateTo])->sum('amount');

        $expenses = (float) $expenseByCategory->sum('total');
        $gross = $revenue - $cogs - $deliveryCost;
        $net = $gross + $otherIncome - $expenses;

        return compact('revenue', 'cogs', 'deliveryCost', 'gross', 'otherIncome', 'expenses', 'net', 'expenseByCategory');
    }

    public function render()
    {
        return view('livewire.reports.profit-loss', [
            'd' => $this->data(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Profit & Loss']);
    }
}
