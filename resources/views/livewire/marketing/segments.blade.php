<div>
    <div class="mb-5"><h1 class="text-xl font-bold text-slate-900">Marketing</h1><p class="text-sm text-slate-500">Audience segments — live recipient counts</p></div>
    <x-marketing-nav active="segments" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($segments as $s)
            <div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200">
                <div class="flex items-start justify-between">
                    <span class="flex h-10 w-10 items-center justify-center rounded-lg {{ $s['b2b'] ? 'bg-violet-500' : 'bg-blue-500' }} text-white"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4 0"/></svg></span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $s['b2b'] ? 'bg-violet-100 text-violet-700' : 'bg-green-100 text-green-700' }}">{{ $s['b2b'] ? 'B2B' : 'B2C' }}</span>
                </div>
                <div class="mt-3 text-sm font-semibold text-slate-800">{{ $s['label'] }}</div>
                <div class="mt-1 text-2xl font-bold tabular-nums text-slate-900">{{ number_format($s['count']) }}</div>
                <div class="text-xs text-slate-400">recipients</div>
                @can('marketing.manage')
                    <a href="{{ route('marketing.index') }}" wire:navigate class="mt-3 inline-block text-xs font-semibold text-blue-600 hover:text-blue-700">Create campaign →</a>
                @endcan
            </div>
        @endforeach
    </div>
</div>
