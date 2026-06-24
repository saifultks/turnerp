<div>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div><h1 class="text-xl font-bold text-slate-900">Tenants</h1><p class="text-sm text-slate-500">Create and manage all companies on the platform</p></div>
        <button wire:click="create" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>New Tenant</button>
    </div>

    <div class="rounded-2xl bg-white ring-1 ring-slate-200">
        <div class="border-b border-slate-100 px-5 py-3"><input type="search" wire:model.live.debounce.300ms="search" placeholder="Search tenants…" class="w-full max-w-xs rounded-lg border-slate-200 text-sm"></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100 text-sm">
                <thead class="bg-slate-50 text-left text-[11px] font-semibold uppercase tracking-wide text-slate-400"><tr><th class="px-4 py-2.5">Company</th><th class="px-4 py-2.5">Mode</th><th class="px-4 py-2.5 text-right">Users</th><th class="px-4 py-2.5">Subscription</th><th class="px-4 py-2.5">Status</th><th class="px-4 py-2.5 text-right">Actions</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tenants as $t)
                        @php $sub = $t->subscription(); $subActive = $sub && $sub->isActive(); $days = $sub?->daysLeft(); @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-2.5 font-medium text-slate-700">{{ $t->name }}<div class="text-[11px] text-slate-400">{{ $t->slug }} · {{ $t->created_at->format('M j, Y') }}</div></td>
                            <td class="px-4 py-2.5"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">{{ ucfirst($t->inventory_mode?->value ?? 'clothing') }}</span></td>
                            <td class="px-4 py-2.5 text-right tabular-nums text-slate-600">{{ $t->users_count }}</td>
                            <td class="px-4 py-2.5">
                                @if ($sub)
                                    <div class="text-slate-700">{{ $sub->plan?->name ?? 'Custom' }}</div>
                                    <div class="text-[11px] {{ $subActive ? 'text-slate-400' : 'text-red-500' }}">
                                        @if ($sub->status === 'cancelled') Cancelled
                                        @elseif ($sub->ends_at) {{ $subActive ? $days.' days left' : 'Expired '.$sub->ends_at->format('M j') }}
                                        @else Active @endif
                                    </div>
                                @else
                                    <span class="text-[11px] text-red-500">No subscription</span>
                                @endif
                            </td>
                            <td class="px-4 py-2.5">
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ ! $t->is_active ? 'bg-red-100 text-red-700' : ($subActive ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ ! $t->is_active ? 'Suspended' : ($subActive ? 'Active' : 'Unpaid') }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                <button wire:click="openSub({{ $t->id }})" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700">Subscription</button>
                                <button wire:click="openDomains({{ $t->id }})" class="ml-2 text-xs font-semibold text-sky-600 hover:text-sky-700">Domains</button>
                                <button wire:click="loginAs({{ $t->id }})" class="ml-2 text-xs font-semibold text-indigo-600 hover:text-indigo-700">Login as</button>
                                <button wire:click="toggleSuspend({{ $t->id }})" wire:confirm="{{ $t->is_active ? 'Suspend this tenant? Their users will be blocked.' : 'Reactivate this tenant?' }}" class="ml-2 text-xs font-semibold {{ $t->is_active ? 'text-amber-600 hover:text-amber-700' : 'text-green-600 hover:text-green-700' }}">{{ $t->is_active ? 'Suspend' : 'Activate' }}</button>
                                <button wire:click="delete({{ $t->id }})" wire:confirm="PERMANENTLY delete '{{ $t->name }}' and ALL its data? This cannot be undone." class="ml-2 text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-12 text-center text-slate-400">No tenants found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $tenants->links() }}</div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">New Tenant</h3>
                <p class="text-xs text-slate-400">Creates a company + its first Super Admin account.</p>
                <form wire:submit="save" class="mt-4 space-y-4">
                    <div class="rounded-lg bg-slate-50 p-3">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Company</div>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            <div class="col-span-2"><label class="block text-xs font-medium text-slate-500">Company Name *</label><input type="text" wire:model="companyName" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('companyName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label class="block text-xs font-medium text-slate-500">Currency</label><select wire:model="currency" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="BDT">BDT</option><option value="USD">USD</option><option value="INR">INR</option></select></div>
                            <div><label class="block text-xs font-medium text-slate-500">Inventory Mode</label><select wire:model="inventoryMode" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="clothing">Clothing</option><option value="general">General</option></select></div>
                            <div><label class="block text-xs font-medium text-slate-500">Plan</label><select wire:model="planId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"><option value="">— No plan —</option>@foreach ($plans as $pl)<option value="{{ $pl->id }}">{{ $pl->name }} (৳{{ number_format($pl->price,0) }}/{{ $pl->interval }})</option>@endforeach</select></div>
                            <div><label class="block text-xs font-medium text-slate-500">Duration (months)</label><input type="number" min="1" max="60" wire:model="months" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('months')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        </div>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3">
                        <div class="text-xs font-semibold uppercase tracking-wide text-slate-400">Admin Account</div>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            <div><label class="block text-xs font-medium text-slate-500">Admin Name *</label><input type="text" wire:model="adminName" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('adminName')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                            <div><label class="block text-xs font-medium text-slate-500">Admin Email *</label><input type="email" wire:model="adminEmail" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('adminEmail')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                            <div class="col-span-2"><label class="block text-xs font-medium text-slate-500">Password *</label><input type="text" wire:model="adminPassword" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" placeholder="min 8 chars">@error('adminPassword')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showModal', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancel</button><button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Create Tenant</button></div>
                </form>
            </div>
        </div>
    @endif

    @if ($showDomains)
        @php $domCompany = \App\Models\Company::with('domains')->find($domCompanyId); $base = config('platform.domain'); @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-lg rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Domains — {{ $domCompany?->name }}</h3>

                <div class="mt-4">
                    <label class="block text-xs font-medium text-slate-500">Subdomain</label>
                    <div class="mt-1 flex items-center gap-2">
                        <input type="text" wire:model="domSubdomain" class="block w-40 rounded-lg border-slate-300 text-sm" placeholder="acme">
                        <span class="text-sm text-slate-400">.{{ $base ?: 'yourdomain.com' }}</span>
                        <button wire:click="saveSubdomain" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Save</button>
                    </div>
                    @error('domSubdomain')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    @if (! $base)<p class="mt-1 text-[11px] text-amber-600">Set <code>PLATFORM_DOMAIN</code> in .env to activate subdomains.</p>@endif
                </div>

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <label class="block text-xs font-medium text-slate-500">Custom Domains</label>
                    <div class="mt-2 space-y-1.5">
                        @forelse ($domCompany?->domains ?? [] as $d)
                            <div class="flex items-center justify-between rounded-lg border border-slate-200 px-3 py-2 text-sm">
                                <span class="font-medium text-slate-700">{{ $d->host }}</span>
                                <div class="flex items-center gap-2">
                                    <button wire:click="toggleVerify({{ $d->id }})" class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $d->verified_at ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-700' }}">{{ $d->verified_at ? 'Verified' : 'Pending' }}</button>
                                    <button wire:click="deleteDomain({{ $d->id }})" wire:confirm="Remove this domain?" class="text-xs font-semibold text-red-500 hover:text-red-600">Delete</button>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400">No custom domains yet.</p>
                        @endforelse
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <input type="text" wire:model="newDomainHost" class="block flex-1 rounded-lg border-slate-300 text-sm" placeholder="shop.acme.com">
                        <button wire:click="addDomain" class="rounded-lg bg-sky-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-700">Add</button>
                    </div>
                    @error('newDomainHost')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    <p class="mt-2 text-[11px] text-slate-400">Customer points their domain (A record / CNAME) to your server, you add it as an alias in the panel, then mark it Verified.</p>
                </div>

                <div class="mt-5 flex justify-end border-t border-slate-100 pt-4"><button type="button" wire:click="$set('showDomains', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Close</button></div>
            </div>
        </div>
    @endif

    @if ($showSub)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 p-4">
            <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
                <h3 class="text-base font-semibold text-slate-800">Manage Subscription</h3>
                <p class="text-xs text-slate-400">Assign a plan and extend the paid period.</p>
                <form wire:submit="saveSub" class="mt-4 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Plan *</label><select wire:model="subPlanId" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@foreach ($plans as $pl)<option value="{{ $pl->id }}">{{ $pl->name }} (৳{{ number_format($pl->price,0) }}/{{ $pl->interval }})</option>@endforeach</select>@error('subPlanId')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror</div>
                    <div><label class="block text-xs font-medium text-slate-500">Extend by (months) *</label><input type="number" min="1" max="60" wire:model="subMonths" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">@error('subMonths')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror<p class="mt-1 text-[11px] text-slate-400">Adds to the current end date if still active, otherwise starts today.</p></div>
                    <div class="flex items-center justify-between border-t border-slate-100 pt-4">
                        <button type="button" wire:click="cancelSub({{ $subCompanyId }})" wire:confirm="Cancel this tenant's subscription? They will lose access." class="text-xs font-semibold text-red-500 hover:text-red-600">Cancel subscription</button>
                        <div class="flex gap-2"><button type="button" wire:click="$set('showSub', false)" class="rounded-lg px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">Close</button><button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Apply</button></div>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
