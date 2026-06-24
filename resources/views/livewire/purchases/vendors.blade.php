<div class="p-4 sm:p-6">
    <x-purchases-nav active="vendors" />

    @if (session('saved'))
        <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ session('error') }}</div>
    @endif

    {{-- KPI Cards --}}
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-6">
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Vendors</p>
            <p class="mt-1 text-2xl font-bold text-slate-800">{{ number_format($this->kpis['total']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Active</p>
            <p class="mt-1 text-2xl font-bold text-blue-600">{{ number_format($this->kpis['active']) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Purchases</p>
            <p class="mt-1 text-2xl font-bold text-slate-800">৳{{ number_format($this->kpis['total_purchases'], 0) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Total Paid</p>
            <p class="mt-1 text-2xl font-bold text-green-600">৳{{ number_format($this->kpis['total_paid'], 0) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Received from Vendors</p>
            <p class="mt-1 text-2xl font-bold text-purple-600">৳{{ number_format($this->kpis['total_received'], 0) }}</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm ring-1 ring-slate-200">
            <p class="text-xs text-slate-500">Net Due</p>
            <p class="mt-1 text-2xl font-bold text-red-600">৳{{ number_format($this->kpis['total_due'], 0) }}</p>
        </div>
    </div>

    {{-- Toolbar --}}
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <input wire:model.live.debounce="search" type="search" placeholder="Search vendors…"
               class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-400 focus:ring-0 sm:w-64">
        <select wire:model.live="statusFilter" class="h-9 rounded-lg border-slate-200 bg-white text-sm shadow-sm">
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
        <div class="ml-auto">
            <button wire:click="openCreate" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
                + New Vendor
            </button>
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-xs font-semibold uppercase text-slate-500">
                <tr>
                    <th class="px-4 py-3 text-left">Vendor</th>
                    <th class="px-4 py-3 text-left">Contact</th>
                    <th class="px-4 py-3 text-right">Purchases</th>
                    <th class="px-4 py-3 text-right">Total (৳)</th>
                    <th class="px-4 py-3 text-right">Paid (৳)</th>
                    <th class="px-4 py-3 text-right">Received (৳)</th>
                    <th class="px-4 py-3 text-right">Due (৳)</th>
                    <th class="px-4 py-3 text-center">Status</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-50">
                @forelse ($this->vendors as $vendor)
                    @php
                        $purchased = (float) $vendor->purchases_sum_total;
                        $paid      = (float) ($vendor->payments_sum_amount ?? 0);
                        $received  = (float) ($vendor->receipts_sum_amount ?? 0);
                        $due       = $purchased + (float) $vendor->opening_balance - $paid - $received;
                    @endphp
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3">
                            <div class="font-medium text-slate-800">{{ $vendor->name }}</div>
                            @if($vendor->code)<div class="text-xs text-slate-400">{{ $vendor->code }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-slate-500">
                            @if($vendor->phone)<div>{{ $vendor->phone }}</div>@endif
                            @if($vendor->email)<div class="text-xs">{{ $vendor->email }}</div>@endif
                        </td>
                        <td class="px-4 py-3 text-right text-slate-600">{{ $vendor->purchases_count }}</td>
                        <td class="px-4 py-3 text-right font-medium">{{ number_format($purchased, 0) }}</td>
                        <td class="px-4 py-3 text-right text-green-600">{{ number_format($paid, 0) }}</td>
                        <td class="px-4 py-3 text-right text-purple-600">{{ number_format($received, 0) }}</td>
                        <td class="px-4 py-3 text-right font-semibold {{ $due > 0 ? 'text-red-600' : ($due < 0 ? 'text-blue-600' : 'text-slate-400') }}">
                            {{ number_format(abs($due), 0) }}
                            @if($due < 0)<span class="text-xs font-normal">(credit)</span>@endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $vendor->is_active ? 'bg-green-100 text-green-700' : 'bg-slate-100 text-slate-500' }}">
                                {{ $vendor->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                {{-- Record Receipt --}}
                                <button wire:click="openReceipt({{ $vendor->id }})"
                                        title="Record payment received from vendor"
                                        class="rounded p-1.5 text-slate-400 hover:bg-purple-50 hover:text-purple-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                    </svg>
                                </button>
                                <button wire:click="openEdit({{ $vendor->id }})" class="rounded p-1.5 text-slate-400 hover:text-blue-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button wire:click="toggleActive({{ $vendor->id }})" class="rounded p-1.5 text-slate-400 hover:text-amber-600" title="{{ $vendor->is_active ? 'Deactivate' : 'Activate' }}">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
                                </button>
                                <button wire:click="delete({{ $vendor->id }})" wire:confirm="Delete this vendor?" class="rounded p-1.5 text-slate-400 hover:text-red-600">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="py-12 text-center text-sm text-slate-400">No vendors yet. Add your first vendor.</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="border-t border-slate-100 px-4 py-3">{{ $this->vendors->links() }}</div>
    </div>

    {{-- Create / Edit Drawer --}}
    @if ($showForm)
        <div class="fixed inset-0 z-40 flex" x-data>
            <div class="absolute inset-0 bg-black/40" wire:click="$set('showForm', false)"></div>
            <div class="relative ml-auto flex h-full w-full max-w-md flex-col bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
                    <h2 class="text-base font-semibold text-slate-800">{{ $editId ? 'Edit Vendor' : 'New Vendor' }}</h2>
                    <button wire:click="$set('showForm', false)" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <div class="flex-1 space-y-4 overflow-y-auto p-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Name <span class="text-red-500">*</span></label>
                        <input wire:model="formName" type="text" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-blue-400 focus:ring-0">
                        @error('formName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Code / ID</label>
                            <input wire:model="formCode" type="text" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Opening Balance (৳)</label>
                            <input wire:model="formOpeningBalance" type="number" step="0.01" min="0" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Phone</label>
                            <input wire:model="formPhone" type="text" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Email</label>
                            <input wire:model="formEmail" type="email" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                            @error('formEmail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Address</label>
                        <textarea wire:model="formAddress" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Bank Info</label>
                        <textarea wire:model="formBankInfo" rows="3" placeholder="Bank name, account number, branch…"
                                  class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea>
                    </div>
                </div>
                <div class="border-t border-slate-200 px-5 py-4">
                    <div class="flex gap-3">
                        <button wire:click="$set('showForm', false)" class="flex-1 rounded-lg border border-slate-200 py-2 text-sm text-slate-600 hover:bg-slate-50">Cancel</button>
                        <button wire:click="save" wire:loading.attr="disabled" class="flex-1 rounded-lg bg-blue-600 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
                            <span wire:loading.remove wire:target="save">Save Vendor</span>
                            <span wire:loading wire:target="save">Saving…</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Vendor Receipt Modal --}}
    @if ($showReceipt)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4">
            <div class="absolute inset-0 bg-black/50" wire:click="$set('showReceipt', false)"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white shadow-xl">
                {{-- Header --}}
                <div class="flex items-center gap-3 border-b border-slate-200 px-6 py-4">
                    <div class="flex h-9 w-9 items-center justify-center rounded-full bg-purple-100 text-purple-600">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-semibold text-slate-800">Record Vendor Receipt</h2>
                        <p class="text-xs text-slate-500">Payment received FROM vendor (refund / credit)</p>
                    </div>
                    <button wire:click="$set('showReceipt', false)" class="ml-auto text-slate-400 hover:text-slate-600">✕</button>
                </div>

                {{-- Body --}}
                <div class="space-y-4 p-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Amount (৳) <span class="text-red-500">*</span></label>
                            <input wire:model="receiptAmount" type="number" step="0.01" min="0.01"
                                   placeholder="0.00"
                                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-purple-400 focus:ring-0">
                            @error('receiptAmount')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700">Date <span class="text-red-500">*</span></label>
                            <input wire:model="receiptDate" type="date"
                                   class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-purple-400 focus:ring-0">
                            @error('receiptDate')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Payment Method</label>
                        <select wire:model="receiptMethod" class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-purple-400 focus:ring-0">
                            <option value="cash">Cash</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="mobile_banking">Mobile Banking</option>
                            <option value="cheque">Cheque</option>
                            <option value="other">Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Reference / Transaction ID</label>
                        <input wire:model="receiptRef" type="text" placeholder="Optional"
                               class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-purple-400 focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700">Notes</label>
                        <textarea wire:model="receiptNotes" rows="2" placeholder="Reason for refund, credit note number, etc."
                                  class="mt-1 block w-full rounded-lg border-slate-300 text-sm focus:border-purple-400 focus:ring-0"></textarea>
                    </div>
                </div>

                {{-- Footer --}}
                <div class="flex gap-3 border-t border-slate-200 px-6 py-4">
                    <button wire:click="$set('showReceipt', false)"
                            class="flex-1 rounded-lg border border-slate-200 py-2.5 text-sm text-slate-600 hover:bg-slate-50">
                        Cancel
                    </button>
                    <button wire:click="saveReceipt" wire:loading.attr="disabled"
                            class="flex-1 rounded-lg bg-purple-600 py-2.5 text-sm font-semibold text-white hover:bg-purple-700 disabled:opacity-50">
                        <span wire:loading.remove wire:target="saveReceipt">Save Receipt</span>
                        <span wire:loading wire:target="saveReceipt">Saving…</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
