<?php

namespace App\Livewire\Finance;

use App\Enums\PaymentMethod;
use App\Models\Account;
use App\Models\BankAccount;
use App\Models\Payable;
use App\Models\Receivable;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Overview extends Component
{
    use WithPagination;

    #[Url]
    public string $dateFrom = '';

    #[Url]
    public string $dateTo = '';

    public string $ieGrouping = 'daily';

    public string $cfGrouping = 'daily';

    public string $txnTab = 'all';

    // New transaction modal
    public bool $showModal = false;

    public string $txType = 'income';

    public string $category = '';

    public string $amount = '';

    public ?string $payee = null;

    public ?int $bankAccountId = null;

    public ?int $toBankAccountId = null;

    public string $paymentMethod = 'cash';

    public string $status = 'completed';

    public string $transaction_date = '';

    public ?string $reference = null;

    public ?string $description = null;

    public function mount(): void
    {
        $this->authorize('finance.view');
        $this->dateFrom = $this->dateFrom ?: now()->subDays(7)->toDateString();
        $this->dateTo = $this->dateTo ?: now()->toDateString();
        $this->transaction_date = now()->toDateString();
    }

    public function updating($name): void
    {
        if (in_array($name, ['txnTab', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    private function range(): array
    {
        return [Carbon::parse($this->dateFrom)->startOfDay(), Carbon::parse($this->dateTo)->endOfDay()];
    }

    private function delta(float $cur, float $prev): ?float
    {
        return $prev != 0.0 ? round(($cur - $prev) / abs($prev) * 100, 1) : null;
    }

    public function kpis(): array
    {
        [$from, $to] = $this->range();
        $days = max(1, (int) $from->diffInDays($to) + 1);
        $pFrom = (clone $from)->subDays($days);
        $pTo = (clone $from)->subSecond();

        $sum = fn (string $type, $a, $b) => (float) Transaction::where('type', $type)
            ->where('status', 'completed')->whereBetween('transaction_date', [$a, $b])->sum('amount');

        $income = $sum('income', $from, $to);
        $expense = $sum('expense', $from, $to);
        $pIncome = $sum('income', $pFrom, $pTo);
        $pExpense = $sum('expense', $pFrom, $pTo);

        $balance = (float) BankAccount::where('is_active', true)->sum('current_balance');
        $receivable = (float) Receivable::where('status', '!=', 'paid')->sum('amount') - (float) Receivable::where('status', '!=', 'paid')->sum('paid_amount');
        $payable = (float) Payable::where('status', '!=', 'paid')->sum('amount') - (float) Payable::where('status', '!=', 'paid')->sum('paid_amount');

        return [
            'balance' => $balance,
            'balance_delta' => $this->delta($income - $expense, $pIncome - $pExpense),
            'income' => $income, 'income_delta' => $this->delta($income, $pIncome),
            'expense' => $expense, 'expense_delta' => $this->delta($expense, $pExpense),
            'net' => $income - $expense, 'net_delta' => $this->delta($income - $expense, $pIncome - $pExpense),
            'receivable' => max(0, $receivable),
            'payable' => max(0, $payable),
        ];
    }

    /** Bucket income/expense over the selected range by grouping. */
    private function periodSeries(string $grouping): array
    {
        [$from, $to] = $this->range();
        $buckets = [];

        if ($grouping === 'monthly') {
            $cursor = (clone $from)->startOfMonth();
            while ($cursor <= $to) {
                $buckets[$cursor->format('Y-m')] = ['label' => $cursor->format('M Y'), 'income' => 0.0, 'expense' => 0.0];
                $cursor->addMonth();
            }
        } elseif ($grouping === 'weekly') {
            $cursor = (clone $from)->startOfWeek();
            while ($cursor <= $to) {
                $buckets[$cursor->format('o-W')] = ['label' => $cursor->format('M j'), 'income' => 0.0, 'expense' => 0.0];
                $cursor->addWeek();
            }
        } else {
            $cursor = clone $from;
            while ($cursor <= $to) {
                $buckets[$cursor->format('Y-m-d')] = ['label' => $cursor->format('M j'), 'income' => 0.0, 'expense' => 0.0];
                $cursor->addDay();
            }
        }

        $keyOf = function ($date) use ($grouping) {
            $c = Carbon::parse($date);

            return match ($grouping) {
                'monthly' => $c->format('Y-m'),
                'weekly' => $c->format('o-W'),
                default => $c->format('Y-m-d'),
            };
        };

        $rows = Transaction::whereIn('type', ['income', 'expense'])->where('status', 'completed')
            ->whereBetween('transaction_date', [$from, $to])->get(['type', 'transaction_date', 'amount']);
        foreach ($rows as $t) {
            $k = $keyOf($t->transaction_date);
            if (isset($buckets[$k])) {
                $buckets[$k][$t->type->value] += (float) $t->amount;
            }
        }

        return array_values($buckets);
    }

    /** Income vs Expense area/line chart geometry. */
    private function incomeExpenseChart(): array
    {
        $series = $this->periodSeries($this->ieGrouping);
        $w = 640;
        $h = 240;
        $pad = 24;
        $max = max(1, max(array_merge(array_column($series, 'income'), array_column($series, 'expense'))));
        $n = max(1, count($series) - 1);
        $x = fn ($i) => round($pad + $i / $n * ($w - 2 * $pad), 1);
        $y = fn ($v) => round($h - 24 - $v / $max * ($h - 48), 1);

        $incomePts = collect($series)->map(fn ($d, $i) => $x($i).','.$y($d['income']))->implode(' ');
        $expensePts = collect($series)->map(fn ($d, $i) => $x($i).','.$y($d['expense']))->implode(' ');
        $area = $incomePts === '' ? '' : 'M'.$x(0).','.$y(0).' L'.str_replace(' ', ' L', $incomePts).' L'.$x(count($series) - 1).','.$y(0).' Z';

        return [
            'w' => $w, 'h' => $h, 'incomePts' => $incomePts, 'expensePts' => $expensePts, 'area' => $area,
            'labels' => array_column($series, 'label'), 'max' => $max,
        ];
    }

    /** Cash flow: inflow/outflow bars + net flow line (net may be negative). */
    private function cashFlowChart(): array
    {
        $series = $this->periodSeries($this->cfGrouping);
        $w = 640;
        $h = 240;
        $pad = 24;
        $nets = array_map(fn ($d) => $d['income'] - $d['expense'], $series);
        $scale = max(1, max(array_merge(array_column($series, 'income'), array_column($series, 'expense'), array_map('abs', $nets))));
        $count = count($series);
        $slot = $count > 0 ? ($w - 2 * $pad) / $count : 0;
        $base = round($h * 0.62, 1); // zero line
        $bars = [];
        foreach ($series as $i => $d) {
            $cx = $pad + $slot * $i + $slot / 2;
            $bw = max(4, $slot * 0.28);
            $bars[] = [
                'inX' => round($cx - $bw - 1, 1), 'outX' => round($cx + 1, 1), 'bw' => round($bw, 1),
                'inH' => round($d['income'] / $scale * ($base - 16), 1),
                'outH' => round($d['expense'] / $scale * ($base - 16), 1),
                'netX' => round($cx, 1),
                'netY' => round($base - ($d['income'] - $d['expense']) / $scale * ($base - 16), 1),
                'label' => $d['label'], 'net' => $d['income'] - $d['expense'],
            ];
        }
        $netPts = collect($bars)->map(fn ($b) => $b['netX'].','.$b['netY'])->implode(' ');

        return ['w' => $w, 'h' => $h, 'base' => $base, 'bars' => $bars, 'netPts' => $netPts, 'labels' => array_column($series, 'label')];
    }

    private function donut(array $data): array
    {
        $c = 2 * M_PI * 54;
        $total = max(1, array_sum(array_column($data, 'value')));
        $prev = 0;
        $slices = [];
        foreach ($data as $d) {
            $seg = $d['value'] / $total * $c;
            $slices[] = [
                'label' => $d['label'], 'value' => $d['value'], 'color' => $d['color'], 'pct' => $d['pct'],
                'dash' => round($seg, 2), 'gap' => round($c - $seg, 2), 'offset' => round(-$prev, 2),
            ];
            $prev += $seg;
        }

        return ['slices' => $slices];
    }

    public function accountSummary(): array
    {
        $bank = (float) BankAccount::where('is_active', true)->where('type', 'bank')->sum('current_balance');
        $cash = (float) BankAccount::where('is_active', true)->whereIn('type', ['cash', 'mobile'])->sum('current_balance');
        $k = $this->kpis();
        $receivable = $k['receivable'];
        $payable = $k['payable'];

        $gross = max(1, $bank + $cash + $receivable + $payable);
        $donut = $this->donut([
            ['label' => 'Bank Balance', 'value' => $bank, 'color' => '#22c55e', 'pct' => round($bank / $gross * 100, 1)],
            ['label' => 'Cash in Hand', 'value' => $cash, 'color' => '#3b82f6', 'pct' => round($cash / $gross * 100, 1)],
            ['label' => 'Receivables', 'value' => $receivable, 'color' => '#f59e0b', 'pct' => round($receivable / $gross * 100, 1)],
            ['label' => 'Payables', 'value' => $payable, 'color' => '#ef4444', 'pct' => -round($payable / $gross * 100, 1)],
        ]);

        return [
            'bank' => $bank, 'cash' => $cash, 'receivable' => $receivable, 'payable' => $payable,
            'total' => $bank + $cash, 'donut' => $donut,
        ];
    }

    /** Aging of receivables by overdue bucket. */
    public function aging(): array
    {
        $buckets = ['0-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '90+' => 0.0];
        foreach (Receivable::where('status', '!=', 'paid')->get() as $r) {
            $buckets[$r->agingBucket()] += $r->outstanding;
        }
        $total = max(1, array_sum($buckets));

        return [
            'rows' => collect($buckets)->map(fn ($v, $k) => [
                'label' => $k === '90+' ? '90+ Days' : $k.' Days', 'amount' => $v, 'pct' => round($v / $total * 100, 1),
            ])->values()->all(),
            'total' => array_sum($buckets),
        ];
    }

    // ---- New transaction modal ----

    public function openModal(string $type = 'income'): void
    {
        $this->authorize('finance.manage');
        $this->reset(['category', 'amount', 'payee', 'bankAccountId', 'toBankAccountId', 'reference', 'description']);
        $this->resetErrorBag();
        $this->txType = $type;
        $this->paymentMethod = 'cash';
        $this->status = 'completed';
        $this->transaction_date = now()->toDateString();
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'txType' => 'required|in:income,expense,transfer',
            'category' => 'required|string|max:120',
            'amount' => 'required|numeric|min:0.01',
            'payee' => 'nullable|string|max:255',
            'bankAccountId' => 'nullable|exists:bank_accounts,id',
            'toBankAccountId' => 'nullable|exists:bank_accounts,id|different:bankAccountId',
            'paymentMethod' => 'required|string',
            'status' => 'required|in:completed,pending',
            'transaction_date' => 'required|date',
            'reference' => 'nullable|string|max:120',
            'description' => 'nullable|string|max:500',
        ]);

        $from = $this->bankAccountId ? BankAccount::find($this->bankAccountId) : null;
        $to = $this->toBankAccountId ? BankAccount::find($this->toBankAccountId) : null;

        Transaction::create([
            'txn_no' => Transaction::nextNumber(),
            'type' => $data['txType'],
            'category' => $data['category'],
            'account' => $from?->name,
            'to_account' => $to?->name,
            'amount' => $data['amount'],
            'payee' => $this->payee,
            'payment_method' => $data['paymentMethod'],
            'status' => $data['status'],
            'reference' => $this->reference,
            'description' => $this->description,
            'transaction_date' => $data['transaction_date'],
            'user_id' => auth()->id(),
        ]);

        // Reflect completed transactions on bank balances.
        if ($data['status'] === 'completed') {
            $amt = (float) $data['amount'];
            if ($data['txType'] === 'income' && $from) {
                $from->increment('current_balance', $amt);
            } elseif ($data['txType'] === 'expense' && $from) {
                $from->decrement('current_balance', $amt);
            } elseif ($data['txType'] === 'transfer') {
                $from?->decrement('current_balance', $amt);
                $to?->increment('current_balance', $amt);
            }
        }

        $this->showModal = false;
        session()->flash('saved', 'Transaction '.($this->txType).' recorded.');
    }

    public function render()
    {
        $transactions = Transaction::query()
            ->when($this->txnTab !== 'all', fn ($q) => $q->where('type', $this->txnTab))
            ->latest('transaction_date')->latest('id')->paginate(8);

        return view('livewire.finance.overview', [
            'kpis' => $this->kpis(),
            'ieChart' => $this->incomeExpenseChart(),
            'cfChart' => $this->cashFlowChart(),
            'summary' => $this->accountSummary(),
            'aging' => $this->aging(),
            'transactions' => $transactions,
            'banks' => BankAccount::where('is_active', true)->orderBy('name')->get(),
            'categories' => Account::where('is_active', true)->orderBy('name')->pluck('name')->all(),
            'payMethods' => PaymentMethod::options(),
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Finance']);
    }
}
