<?php

namespace App\Livewire\Finance;

use App\Enums\PaymentMethod;
use App\Models\BankAccount;
use App\Models\Employee;
use App\Models\SalaryPayment;
use App\Models\Transaction;
use Illuminate\Support\Carbon;
use Livewire\Component;

class Payroll extends Component
{
    public string $tab = 'employees';

    // Employee modal
    public bool $showEmployee = false;

    public ?int $employeeId = null;

    public string $name = '';

    public ?string $designation = null;

    public ?string $phone = null;

    public ?string $email = null;

    public string $monthly_salary = '0';

    public ?string $joining_date = null;

    public bool $is_active = true;

    // Pay-salary modal
    public bool $showPay = false;

    public ?int $payEmployeeId = null;

    public string $period = '';

    public string $amount = '0';

    public string $paymentMethod = 'cash';

    public ?int $bankAccountId = null;

    public ?string $note = null;

    public function mount(): void
    {
        $this->authorize('finance.view');
        $this->period = now()->startOfMonth()->toDateString();
    }

    // ---- Employees ----

    public function createEmployee(): void
    {
        $this->authorize('finance.manage');
        $this->reset(['employeeId', 'name', 'designation', 'phone', 'email']);
        $this->monthly_salary = '0';
        $this->joining_date = now()->toDateString();
        $this->is_active = true;
        $this->resetErrorBag();
        $this->showEmployee = true;
    }

    public function editEmployee(int $id): void
    {
        $this->authorize('finance.manage');
        $e = Employee::findOrFail($id);
        $this->employeeId = $e->id;
        $this->name = $e->name;
        $this->designation = $e->designation;
        $this->phone = $e->phone;
        $this->email = $e->email;
        $this->monthly_salary = (string) $e->monthly_salary;
        $this->joining_date = $e->joining_date?->toDateString();
        $this->is_active = $e->is_active;
        $this->showEmployee = true;
    }

    public function saveEmployee(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'name' => 'required|string|max:160',
            'designation' => 'nullable|string|max:120',
            'phone' => 'nullable|string|max:40',
            'email' => 'nullable|email|max:160',
            'monthly_salary' => 'required|numeric|min:0',
            'joining_date' => 'nullable|date',
            'is_active' => 'boolean',
        ]);
        Employee::updateOrCreate(['id' => $this->employeeId], $data);
        $this->showEmployee = false;
        session()->flash('saved', 'Employee saved.');
    }

    public function deleteEmployee(int $id): void
    {
        $this->authorize('finance.manage');
        Employee::findOrFail($id)->delete();
        session()->flash('saved', 'Employee removed.');
    }

    // ---- Salary payment ----

    public function openPay(int $employeeId): void
    {
        $this->authorize('finance.manage');
        $e = Employee::findOrFail($employeeId);
        $this->payEmployeeId = $e->id;
        $this->amount = (string) $e->monthly_salary;
        $this->period = now()->startOfMonth()->toDateString();
        $this->paymentMethod = 'cash';
        $this->bankAccountId = null;
        $this->note = null;
        $this->resetErrorBag();
        $this->showPay = true;
    }

    public function pay(): void
    {
        $this->authorize('finance.manage');
        $data = $this->validate([
            'payEmployeeId' => 'required|exists:employees,id',
            'period' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'paymentMethod' => 'required|string',
            'bankAccountId' => 'nullable|exists:bank_accounts,id',
            'note' => 'nullable|string|max:255',
        ]);

        $employee = Employee::findOrFail($this->payEmployeeId);
        $bank = $this->bankAccountId ? BankAccount::find($this->bankAccountId) : null;
        $period = Carbon::parse($this->period)->startOfMonth();

        // Record the expense in Finance so it shows in transactions/reports.
        $txn = Transaction::create([
            'txn_no' => Transaction::nextNumber(),
            'type' => 'expense',
            'category' => 'Salary',
            'account' => $bank?->name,
            'amount' => $data['amount'],
            'payee' => $employee->name,
            'payment_method' => $data['paymentMethod'],
            'status' => 'completed',
            'description' => 'Salary — '.$employee->name.' ('.$period->format('M Y').')',
            'transaction_date' => now(),
            'user_id' => auth()->id(),
        ]);

        SalaryPayment::create([
            'employee_id' => $employee->id,
            'period' => $period->toDateString(),
            'amount' => $data['amount'],
            'payment_method' => $data['paymentMethod'],
            'paid_on' => now()->toDateString(),
            'status' => 'paid',
            'note' => $this->note,
            'transaction_id' => $txn->id,
            'user_id' => auth()->id(),
        ]);

        if ($bank) {
            $bank->decrement('current_balance', (float) $data['amount']);
        }

        $this->showPay = false;
        session()->flash('saved', 'Salary paid to '.$employee->name.' and recorded as an expense.');
    }

    public function render()
    {
        $monthStart = now()->startOfMonth();

        return view('livewire.finance.payroll', [
            'employees' => Employee::orderByDesc('is_active')->orderBy('name')->get(),
            'payments' => SalaryPayment::with('employee')->latest('period')->latest('id')->paginate(15),
            'banks' => BankAccount::where('is_active', true)->orderBy('name')->get(),
            'payMethods' => PaymentMethod::options(),
            'kpis' => [
                'staff' => Employee::where('is_active', true)->count(),
                'monthly' => (float) Employee::where('is_active', true)->sum('monthly_salary'),
                'paid_month' => (float) SalaryPayment::where('period', $monthStart->toDateString())->sum('amount'),
                'paid_count' => SalaryPayment::where('period', $monthStart->toDateString())->distinct('employee_id')->count('employee_id'),
            ],
            'currency' => auth()->user()->company?->currency ?? 'BDT',
        ])->layout('components.layouts.app', ['title' => 'Payroll']);
    }
}
