<div>
    @if (session('platform'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('platform') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Platform Settings</h1><p class="text-sm text-slate-500">Change the software name, logo and accent shown across the platform.</p></div>
    <x-platform-settings-nav active="branding" />

    @php $logoUrl = \App\Support\Brand::logoUrl(); @endphp

    <div class="grid max-w-4xl gap-6 lg:grid-cols-2">
        {{-- Logo --}}
        <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Software Logo</h2>
            <p class="mt-1 text-sm text-slate-500">Shown on the platform sidebar and login. PNG/SVG, up to 2&nbsp;MB.</p>
            <div class="mt-4 flex items-center gap-4">
                <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-xl bg-slate-100 ring-1 ring-slate-200">
                    @if ($logo && $logo->isPreviewable())
                        <img src="{{ $logo->temporaryUrl() }}" class="h-full w-full object-contain">
                    @elseif ($logo)
                        <span class="text-[10px] font-medium text-green-600">Ready ✓</span>
                    @elseif ($logoUrl)
                        <img src="{{ $logoUrl }}" class="h-full w-full object-contain">
                    @else
                        <span class="text-2xl font-extrabold text-slate-400">{{ \App\Support\Brand::initial() }}</span>
                    @endif
                </div>
                <div class="flex-1">
                    <input type="file" wire:model="logo" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    <div wire:loading wire:target="logo" class="mt-1 text-xs text-slate-500">Uploading…</div>
                    @error('logo') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="mt-4 flex gap-2">
                <button wire:click="saveLogo" wire:loading.attr="disabled" wire:target="saveLogo,logo" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-50">Save Logo</button>
                @if ($logoUrl)<button wire:click="removeLogo" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Remove</button>@endif
            </div>
        </div>

        {{-- Name + tagline + colour --}}
        <form wire:submit="save" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
            <h2 class="text-base font-semibold text-slate-800">Identity</h2>
            <div class="mt-4 space-y-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700">Software name</label>
                    <input type="text" wire:model.live="name" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                    @error('name') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Tagline</label>
                    <input type="text" wire:model.live="tagline" placeholder="Commerce ERP" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700">Accent colour</label>
                    <div class="mt-1 flex items-center gap-3">
                        <input type="color" wire:model.live="color" class="h-9 w-12 cursor-pointer rounded border border-slate-300">
                        <input type="text" wire:model.live="color" class="w-32 rounded-md border-slate-300 text-sm shadow-sm">
                    </div>
                </div>
                {{-- preview chip --}}
                <div class="flex items-center gap-2.5 rounded-lg bg-slate-50 p-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg text-base font-extrabold text-white" style="background-color: {{ $color ?: '#6366f1' }}">{{ strtoupper(substr($name ?: 'D', 0, 1)) }}</span>
                    <div class="leading-tight">
                        <div class="text-sm font-extrabold text-slate-900">{{ $name ?: 'DTEX' }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-widest text-slate-400">{{ $tagline ?: 'Commerce ERP' }}</div>
                    </div>
                </div>
            </div>
            <div class="mt-5 border-t border-slate-100 pt-4">
                <button type="submit" class="rounded-lg px-5 py-2 text-sm font-semibold text-white" style="background-color: {{ $color ?: '#6366f1' }}">Save</button>
            </div>
        </form>
    </div>
</div>
