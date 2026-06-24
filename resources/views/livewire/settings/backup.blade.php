<div class="mx-auto max-w-3xl">
    <div class="mb-1"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Backup &amp; restore your database</p></div>
    <x-settings-nav active="backup" />

    @if (session('saved'))<div class="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4 flex items-center justify-between rounded-xl bg-white p-5 ring-1 ring-slate-200">
        <div><h2 class="text-base font-semibold text-slate-800">Database Backups</h2><p class="text-xs text-slate-500">cPanel-friendly SQL dumps stored in <code>storage/app/backups</code>.</p></div>
        <button wire:click="createBackup" wire:loading.attr="disabled" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700 disabled:opacity-50">
            <span wire:loading.remove wire:target="createBackup">Create Backup</span><span wire:loading wire:target="createBackup">Backing up…</span>
        </button>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">File</th><th class="px-4 py-3">Size</th><th class="px-4 py-3">Created</th><th class="px-4 py-3 text-right">Action</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($backups as $b)
                    <tr class="hover:bg-slate-50">
                        <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $b['name'] }}</td>
                        <td class="px-4 py-3 text-slate-500">{{ number_format($b['size'] / 1024, 1) }} KB</td>
                        <td class="px-4 py-3 text-slate-500">{{ \Illuminate\Support\Carbon::createFromTimestamp($b['created_at'])->format('d M Y, h:i A') }}</td>
                        <td class="px-4 py-3 text-right">
                            <button wire:click="download('{{ $b['name'] }}')" class="text-xs font-medium text-blue-600 hover:text-blue-800">Download</button>
                            <button wire:click="restore('{{ $b['name'] }}')" wire:confirm="Restore this backup? This overwrites current data." class="ml-2 text-xs font-medium text-amber-600 hover:text-amber-800">Restore</button>
                            <button wire:click="delete('{{ $b['name'] }}')" wire:confirm="Delete this backup file?" class="ml-2 text-xs font-medium text-red-600 hover:text-red-800">Delete</button>
                        </td>
                    </tr>
                @empty<tr><td colspan="4" class="px-4 py-12 text-center text-slate-400">No backups yet. Create your first backup.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
</div>
