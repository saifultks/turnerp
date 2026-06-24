@php $tk = $currency === 'BDT' ? '৳' : $currency.' '; $money = fn ($v) => $tk.number_format((float) $v, 0); @endphp
<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Finance</h1><p class="text-sm text-slate-500">Payroll — staff &amp; salary management</p></div>
        @can('finance.manage')<button wire:click="createEmployee" class="inline-flex items-center gap-1.5 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>Add Employee</button>@endcan
    </div>
    <x-finance-nav active="payroll" />

    <div class="mb-5 grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-stat-card label="Active Staff" :value="number_format($kpis['staff'])" iconBg="bg-blue-500" iconPath="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0" />
        <x-stat-card label="Monthly Salary Total" :value="$money($kpis['monthly'])" iconBg="bg-violet-500" iconPath="M12 8c-1.7 0-3 .9-3 2s1.3 2 3 2 3 .9 3 2-1.3 2-3 2m0-8V6m0 12v-2M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        <x-stat-card label="Paid This Month" :value="$money($kpis['paid_month'])" iconBg="bg-green-500" iconPath="M5 13l4 4L19 7" />
        <x-stat-card label="Staff Paid (This Month)" :value="number_format($kpis['paid_count'])" iconBg="bg-amber-500" iconPath="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="flex gap-1 border-b border-slate-100 px-4 pt-2">
            <button wire:click="$set('tab','employees')" class="border-b-2 px-3 py-2.5 text-sm font-medium {{ $tab === 'employees' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">Employees</button>
            <button wire:click="$set('tab','payments')" class="border-b-2 px-3 py-2.5 text-sm font-medium {{ $tab === 'payments' ? 'border-blue-600 text-blue-600' : 'border-transparent text-slate-500 hover:text-slate-700' }}">Salary Payments</button>
        </div>

        @if ($tab === 'employees')
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Name</th><th class="px-4 py-2.5">Designation</th><th class="px-4 py-2.5">Phone</th><th class="px-4 py-2.5 text-right">Monthly Salary</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($employees as $e)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5"><div class="flex items-center gap-2"><span class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-xs font-bold text-blue-700">{{ strtoupper(substr($e->name, 0, 1)) }}</span><span class="font-medium text-slate-700">{{ $e->name }}</span></div></td>
                                <td class="px-4 py-2.5 text-slate-500">{{ $e->designation ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-slate-500">{{ $e->phone ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-right font-medium tabular-nums text-slate-700">{{ $money($e->monthly_salary) }}</td>
                                <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $e->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">{{ $e->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                    @can('finance.manage')
                                        @if ($e->is_active)<button wire:click="openPay({{ $e->id }})" class="text-xs font-semibold text-green-600 hover:text-green-700">Pay Salary</button>@endif
                                        <button wire:click="editEmployee({{ $e->id }})" class="ml-2 text-xs font-semibold text-blue-600 hover:text-blue-700">Edit</button>
                                        <button wire:click="deleteEmployee({{ $e->id }})" wire:confirm="Remove this employee?" class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                                    @endcan
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No employees yet. Click "Add Employee" to start.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100 text-sm">
                    <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Employee</th><th class="px-4 py-2.5">Month</th><th class="px-4 py-2.5 text-right">Amount</th><th class="px-4 py-2.5">Method</th><th class="px-4 py-2.5">Paid On</th><th class="px-4 py-2.5">Status</th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payments as $p)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-medium text-slate-700">{{ $p->employee?->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-slate-500">{{ $p->period->format('M Y') }}</td>
                                <td class="px-4 py-2.5 text-right font-semibold tabular-nums text-slate-700">{{ $money($p->amount) }}</td>
                                <td class="px-4 py-2.5 text-slate-500">{{ \App\Enums\PaymentMethod::tryFrom($p->payment_method)?->label() ?? ucfirst($p->payment_method) }}</td>
                                <td class="px-4 py-2.5 text-slate-500">{{ $p->paid_on?->format('M j, Y') ?? '—' }}</td>
                                <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $p->status === 'paid' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ ucfirst($p->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-slate-400">No salary payments recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 px-4 py-3">{{ $payments->links() }}</div>
        @endif
    </div>

    {{-- Employee modal --}}
    @if ($showEmployee)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">{{ $employeeId ? 'Edit' : 'Add' }} Employee</h3>
                <form wire:submit="saveEmployee" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Name *</label><input type="text" wire:model="name" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('name')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-slate-500">Designation</label><input type="text" wire:model="designation" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-xs font-medium text-slate-500">Phone</label><input type="text" wire:model="phone" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                        <div><label class="block text-xs font-medium text-slate-500">Monthly Salary *</label><input type="number" step="0.01" wire:model="monthly_salary" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('monthly_salary')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-xs font-medium text-slate-500">Joining Date</label><input type="date" wire:model="joining_date" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    </div>
                    <div><label class="block text-xs font-medium text-slate-500">Email</label><input type="email" wire:model="email" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" wire:model="is_active" class="rounded border-slate-300">Active</label>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showEmployee', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save</button></div>
                </form>
            </div>
        </div>
    @endif

    {{-- Pay salary modal --}}
    @if ($showPay)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Pay Salary</h3>
                <form wire:submit="pay" class="mt-4 space-y-3">
                    <div class="grid grid-cols-2 gap-3">
                        <div><label class="block text-xs font-medium text-slate-500">Salary Month *</label><input type="date" wire:model="period" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('period')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-xs font-medium text-slate-500">Amount *</label><input type="number" step="0.01" wire:model="amount" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('amount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        <div><label class="block text-xs font-medium text-slate-500">Payment Method</label><select wire:model="paymentMethod" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($payMethods as $val => $label)<option value="{{ $val }}">{{ $label }}</option>@endforeach</select></div>
                        <div><label class="block text-xs font-medium text-slate-500">Pay From (Account)</label><select wire:model="bankAccountId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="">— None —</option>@foreach ($banks as $b)<option value="{{ $b->id }}">{{ $b->name }}</option>@endforeach</select></div>
                    </div>
                    <div><label class="block text-xs font-medium text-slate-500">Note</label><input type="text" wire:model="note" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <p class="text-[11px] text-slate-400">এই বেতন স্বয়ংক্রিয়ভাবে Finance-এ "Salary" expense হিসেবে যোগ হবে।</p>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showPay', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700">Pay &amp; Record</button></div>
                </form>
            </div>
        </div>
    @endif
</div>
