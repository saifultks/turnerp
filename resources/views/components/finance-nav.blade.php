@props(['active' => 'overview'])
@php
    $tabs = [
        'overview' => ['Overview', 'finance.index'],
        'transactions' => ['Transactions', 'finance.transactions'],
        'income' => ['Income', 'finance.income'],
        'expenses' => ['Expenses', 'finance.expenses'],
        'payroll' => ['Payroll', 'finance.payroll'],
        'bank-accounts' => ['Bank Accounts', 'finance.bank-accounts'],
        'receivables' => ['Receivables', 'finance.receivables'],
        'payables' => ['Payables', 'finance.payables'],
        'chart-of-accounts' => ['Chart of Accounts', 'finance.chart-of-accounts'],
    ];
@endphp
<div class="mb-5 flex gap-1 overflow-x-auto border-b border-slate-200">
    @foreach ($tabs as $key => [$label, $route])
        @if (Route::has($route))
            <a href="{{ route($route) }}" wire:navigate
               class="whitespace-nowrap border-b-2 px-4 py-2.5 text-sm font-medium {{ $active === $key ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">{{ $label }}</a>
        @endif
    @endforeach
</div>
