<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Customize your login page</p></div>
    <x-settings-nav active="login" />

    @php
        $bg = $company->setting('login_bg_image');
        $bgUrl = $bg ? \Illuminate\Support\Facades\Storage::disk('public')->url($bg) : null;
        $logoUrl = $company->logo_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($company->logo_path) : null;
    @endphp

    <div class="grid max-w-5xl gap-6 lg:grid-cols-2">

        {{-- ── Form ── --}}
        <div class="space-y-6">
            <form wire:submit="save" class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Text & Colour</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Headline</label>
                        <input type="text" wire:model.live="login_headline" maxlength="80" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('login_headline') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Tagline</label>
                        <input type="text" wire:model.live="login_tagline" maxlength="160" class="mt-1 block w-full rounded-md border-slate-300 text-sm shadow-sm">
                        @error('login_tagline') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700">Brand colour</label>
                        <div class="mt-1 flex items-center gap-3">
                            <input type="color" wire:model.live="primary_color" class="h-9 w-12 cursor-pointer rounded border border-slate-300">
                            <input type="text" wire:model.live="primary_color" class="w-32 rounded-md border-slate-300 text-sm shadow-sm">
                        </div>
                    </div>
                </div>
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <button type="submit" class="rounded-lg px-5 py-2 text-sm font-semibold text-white" style="background-color: {{ $primary_color ?: '#4f46e5' }}">Save</button>
                </div>
            </form>

            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-base font-semibold text-slate-800">Background Image <span class="text-slate-400">(optional)</span></h2>
                <p class="mt-1 text-sm text-slate-500">Shown behind the left panel. Up to 4&nbsp;MB.</p>
                <div class="mt-3">
                    <input type="file" wire:model="bgImage" accept="image/*" class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-md file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-sm file:font-medium">
                    <div wire:loading wire:target="bgImage" class="mt-1 text-xs text-slate-500">Uploading…</div>
                    @error('bgImage') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="mt-3 flex gap-2">
                    <button wire:click="saveBg" wire:loading.attr="disabled" wire:target="saveBg,bgImage" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">Save Image</button>
                    @if ($bg)<button wire:click="removeBg" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-600 hover:bg-slate-50">Remove</button>@endif
                </div>
            </div>
        </div>

        {{-- ── Live preview ── --}}
        <div>
            <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Preview</div>
            <div class="overflow-hidden rounded-2xl ring-1 ring-slate-200 shadow-sm">
                <div class="flex min-h-[320px]">
                    <div class="relative hidden w-1/2 flex-col justify-between p-6 text-white sm:flex"
                         style="@if($bgImage && $bgImage->isPreviewable()) background-image:linear-gradient(135deg, {{ $primary_color }}dd, #0f172aee), url('{{ $bgImage->temporaryUrl() }}'); background-size:cover; background-position:center; @elseif($bgUrl) background-image:linear-gradient(135deg, {{ $primary_color }}dd, #0f172aee), url('{{ $bgUrl }}'); background-size:cover; background-position:center; @else background-image:linear-gradient(135deg, {{ $primary_color ?: '#4f46e5' }}, #0f172a); @endif">
                        <div class="flex items-center gap-2">
                            @if ($logoUrl)<img src="{{ $logoUrl }}" class="h-8 w-auto max-h-8 rounded bg-white/90 p-0.5 object-contain">@else<div class="flex h-8 w-8 items-center justify-center rounded-lg bg-white/15 text-sm font-extrabold">{{ strtoupper(substr($company->name, 0, 1)) }}</div>@endif
                            <span class="text-sm font-bold">{{ $company->name }}</span>
                        </div>
                        <div>
                            <div class="text-xl font-extrabold leading-tight">{{ $login_headline ?: 'Welcome back 👋' }}</div>
                            <div class="mt-1.5 text-xs text-white/80">{{ $login_tagline }}</div>
                        </div>
                        <div class="text-[10px] text-white/50">&copy; {{ date('Y') }} {{ $company->name }}</div>
                    </div>
                    <div class="flex w-full flex-col justify-center bg-white p-6 sm:w-1/2">
                        <div class="text-lg font-bold text-slate-900">Login</div>
                        <div class="text-xs text-slate-500">Enter your details below to continue.</div>
                        <div class="mt-4 space-y-2.5">
                            <div class="h-9 rounded-lg border border-slate-200 bg-slate-50"></div>
                            <div class="h-9 rounded-lg border border-slate-200 bg-slate-50"></div>
                            <div class="h-9 rounded-lg" style="background-color: {{ $primary_color ?: '#4f46e5' }}"></div>
                        </div>
                    </div>
                </div>
            </div>
            <p class="mt-2 text-xs text-slate-400">Logo comes from <a href="{{ route('settings.invoice') }}" wire:navigate class="text-blue-600 hover:underline">Settings → Invoice</a>.</p>
        </div>
    </div>
</div>
