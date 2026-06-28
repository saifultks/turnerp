<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Customize how your invoices look</p></div>
    <x-settings-nav active="invoice" />

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">

        {{-- ── Logo ── --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Company Logo</h2>
            <p class="mt-1 text-sm text-slate-500">Shown on the invoice header. PNG/JPG, up to 2&nbsp;MB.</p>

            <div class="mt-4 flex items-center gap-4">
                <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
                    @if ($logo && $logo->isPreviewable())
                        <img src="{{ $logo->temporaryUrl() }}" class="h-full w-full object-contain">
                    @elseif ($logo)
                        <span class="px-1 text-center text-[10px] font-medium text-green-600">Ready ✓</span>
                    @elseif ($company->logo_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path) }}" class="h-full w-full object-contain">
                    @else
                        <span class="text-2xl font-extrabold text-slate-400">{{ strtoupper(substr($company->name, 0, 1)) }}</span>
                    @endif
                </div>
                <div class="flex-1">
                    <input type="file" wire:model="logo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    <div wire:loading wire:target="logo" class="mt-1 text-xs text-slate-500">Uploading…</div>
                    @error('logo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="mt-4 flex gap-2">
                <button wire:click="saveLogo" wire:loading.attr="disabled" wire:target="saveLogo,logo" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">Save Logo</button>
                @if ($company->logo_path)
                    <button wire:click="removeLogo" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Remove</button>
                @endif
            </div>
        </div>

        {{-- ── Text & branding ── --}}
        <form wire:submit="save" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Invoice Text</h2>
            <p class="mt-1 text-sm text-slate-500">These appear on every printed invoice.</p>

            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Invoice Title</label>
                    <input type="text" wire:model="invoice_title" placeholder="Customer Invoice" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    <p class="mt-1 text-xs text-slate-400">The label above the big “INVOICE” heading (e.g. Customer Invoice, Tax Invoice).</p>
                    @error('invoice_title') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Thank-you Message</label>
                    <input type="text" wire:model="invoice_thanks" placeholder="Thank you for your business!" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    @error('invoice_thanks') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700">Footer Note <span class="text-slate-400">(optional)</span></label>
                    <textarea wire:model="invoice_footer_note" rows="2" placeholder="Terms, return policy, bank details…" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm"></textarea>
                    @error('invoice_footer_note') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2.5 rounded-lg bg-slate-50 px-3 py-2.5">
                    <input type="checkbox" wire:model="invoice_show_branding" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                    <span class="text-sm text-slate-700">Show “DTEX Commerce · Turn360 Ltd.” branding in footer</span>
                </label>
            </div>

            <div class="mt-5 border-t border-slate-100 pt-4">
                <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Invoice Settings</button>
            </div>
        </form>
    </div>
</div>
