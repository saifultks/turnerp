<div class="mx-auto max-w-4xl">
    <a href="{{ route('customers.index') }}" wire:navigate class="text-sm text-blue-600 hover:text-blue-800">← Back to customers</a>

    <div class="mt-3 grid grid-cols-1 gap-5 lg:grid-cols-3">
        <div class="rounded-xl bg-white p-5 ring-1 ring-slate-200">
            <div class="flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-lg font-bold text-blue-700">{{ strtoupper(substr($customer->name, 0, 1)) }}</div>
            <h2 class="mt-3 text-lg font-bold text-slate-900">{{ $customer->name }}</h2>
            <dl class="mt-3 space-y-1.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-400">Phone</dt><dd class="text-slate-700">{{ $customer->phone ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Email</dt><dd class="text-slate-700">{{ $customer->email ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">City</dt><dd class="text-slate-700">{{ $customer->city ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Address</dt><dd class="text-right text-slate-700">{{ $customer->address ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-slate-400">Source</dt><dd class="text-slate-700">{{ $customer->source ?? '—' }}</dd></div>
            </dl>
        </div>

        <div class="lg:col-span-2">
            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-400">Total Orders</div><div class="mt-1 text-xl font-bold text-slate-800">{{ $totalOrders }}</div></div>
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-400">Total Purchase</div><div class="mt-1 text-xl font-bold text-green-600">{{ number_format($totalPurchase, 0) }}</div></div>
                <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-400">Last Order</div><div class="mt-1 text-sm font-semibold text-slate-700">{{ $lastOrderAt ? \Illuminate\Support\Carbon::parse($lastOrderAt)->format('d M Y') : '—' }}</div></div>
            </div>

            <div class="mt-4 overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
                <div class="border-b border-slate-100 px-4 py-3 text-sm font-semibold text-slate-700">Order History</div>
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($orders as $o)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $o->order_number }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-medium {{ $o->status->color() }}">{{ $o->status->label() }}</span></td>
                                <td class="px-4 py-3 text-right tabular-nums text-slate-700">{{ number_format((float) $o->total, 0) }}</td>
                                <td class="px-4 py-3 text-slate-500">{{ $o->created_at->format('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-10 text-center text-slate-400">No orders yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $orders->links() }}</div>
        </div>
    </div>
</div>
