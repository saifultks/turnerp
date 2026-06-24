@props([
    'label',
    'value' => null,
    'iconPath' => '',
    'iconBg' => 'bg-blue-500',
    'delta' => null,            // float|null percentage
    'deltaLabel' => null,       // e.g. "vs Yesterday"
    'actionLabel' => null,      // e.g. "View Details"
    'actionHref' => null,
    'hint' => null,             // e.g. "Phase 2"
])

<div class="rounded-2xl bg-white p-5 ring-1 ring-slate-200/70">
    <div class="flex items-start gap-4">
        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full {{ $iconBg }} text-white">
            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $iconPath }}"/></svg>
        </div>
        <div class="min-w-0 flex-1">
            <div class="flex items-center justify-between">
                <p class="text-sm font-medium text-slate-500">{{ $label }}</p>
                @if ($hint)<span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold text-slate-400">{{ $hint }}</span>@endif
            </div>
            <p class="mt-1 text-2xl font-bold tabular-nums {{ $value === null ? 'text-slate-300' : 'text-slate-900' }}">
                {{ $value === null ? '—' : $value }}
            </p>

            @if ($delta !== null)
                <p class="mt-1 flex items-center gap-1 text-xs font-medium {{ $delta >= 0 ? 'text-green-600' : 'text-red-600' }}">
                    <span>{{ $delta >= 0 ? '↑' : '↓' }} {{ abs($delta) }}%</span>
                    @if ($deltaLabel)<span class="text-slate-400">{{ $deltaLabel }}</span>@endif
                </p>
            @elseif ($actionLabel)
                @if ($actionHref)
                    <a href="{{ $actionHref }}" wire:navigate class="mt-1 inline-block text-xs font-semibold text-blue-600 hover:text-blue-700">{{ $actionLabel }}</a>
                @else
                    <span class="mt-1 inline-block text-xs font-semibold text-slate-400">{{ $actionLabel }}</span>
                @endif
            @elseif ($deltaLabel)
                <p class="mt-1 text-xs text-slate-400">{{ $deltaLabel }}</p>
            @endif
        </div>
    </div>
</div>
