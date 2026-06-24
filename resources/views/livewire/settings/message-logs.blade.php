<div class="mx-auto max-w-6xl px-4 py-6">
    <div class="mb-1"><h1 class="text-xl font-bold text-slate-900">Settings</h1><p class="text-sm text-slate-500">Email &amp; SMS sent through your connected gateways</p></div>
    <x-settings-nav active="messages" />

    @if (session('saved'))<div class="mb-4 rounded-lg bg-green-50 px-4 py-2 text-sm text-green-700">{{ session('saved') }}</div>@endif

    <div class="mb-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-500">SMS</div><div class="text-2xl font-bold text-slate-800">{{ number_format($stats['sms']) }}</div></div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-500">Email</div><div class="text-2xl font-bold text-slate-800">{{ number_format($stats['email']) }}</div></div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-500">Sent</div><div class="text-2xl font-bold text-green-600">{{ number_format($stats['sent']) }}</div></div>
        <div class="rounded-xl bg-white p-4 ring-1 ring-slate-200"><div class="text-xs text-slate-500">Failed</div><div class="text-2xl font-bold text-red-500">{{ number_format($stats['failed']) }}</div></div>
    </div>

    <div class="mb-3 flex gap-2">
        <select wire:model.live="channel" class="rounded-md border-slate-300 text-sm"><option value="">All channels</option><option value="sms">SMS</option><option value="email">Email</option></select>
        <select wire:model.live="status" class="rounded-md border-slate-300 text-sm"><option value="">All statuses</option><option value="sent">Sent</option><option value="failed">Failed</option></select>
    </div>

    <div class="overflow-hidden rounded-xl bg-white ring-1 ring-slate-200">
        <table class="min-w-full divide-y divide-slate-100 text-sm">
            <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wide text-slate-400">
                <tr><th class="px-4 py-2.5">Time</th><th class="px-4 py-2.5">Channel</th><th class="px-4 py-2.5">To</th><th class="px-4 py-2.5">Message</th><th class="px-4 py-2.5">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="whitespace-nowrap px-4 py-2.5 text-slate-500">{{ $log->created_at->format('M j, h:i A') }}</td>
                        <td class="px-4 py-2.5"><span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $log->channel === 'sms' ? 'bg-indigo-100 text-indigo-700' : 'bg-sky-100 text-sky-700' }}">{{ strtoupper($log->channel) }}</span></td>
                        <td class="px-4 py-2.5 font-medium text-slate-700">{{ $log->to_address }}</td>
                        <td class="max-w-md truncate px-4 py-2.5 text-slate-500">{{ $log->subject ? $log->subject.' — ' : '' }}{{ \Illuminate\Support\Str::limit(strip_tags($log->body ?? ''), 80) }}</td>
                        <td class="px-4 py-2.5">
                            @if ($log->isSent())<span class="rounded-full bg-green-100 px-2 py-0.5 text-[10px] font-medium text-green-700">Sent</span>
                            @else<span class="rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-medium text-red-700" title="{{ $log->error }}">Failed</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-slate-400">No messages sent yet. Connect a gateway under <a href="{{ route('settings.integrations') }}" wire:navigate class="text-blue-600">Settings → Integrations</a>.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
</div>
