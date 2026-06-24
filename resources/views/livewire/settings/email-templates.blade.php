<div>
    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Transactional email templates</p></div>
    <x-settings-nav active="email-templates" />

    <form wire:submit="save" class="space-y-4">
        <p class="text-xs text-slate-400">Use placeholders like <code class="rounded bg-slate-100 px-1">{name}</code>, <code class="rounded bg-slate-100 px-1">{company}</code>, <code class="rounded bg-slate-100 px-1">{order}</code>.</p>
        @foreach ($events as $key => $label)
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <h2 class="text-sm font-semibold text-slate-800">{{ $label }}</h2>
                <div class="mt-3 space-y-3">
                    <div><label class="block text-xs font-medium text-slate-500">Subject</label><input type="text" wire:model="templates.{{ $key }}.subject" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></div>
                    <div><label class="block text-xs font-medium text-slate-500">Body</label><textarea wire:model="templates.{{ $key }}.body" rows="3" class="mt-1 block w-full rounded-lg border-slate-300 text-sm"></textarea></div>
                </div>
            </div>
        @endforeach
        <button type="submit" class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-semibold text-white hover:bg-blue-700">Save Templates</button>
    </form>
</div>
