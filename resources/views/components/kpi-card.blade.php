@props([
    'label',
    'value' => null,
    'accent' => 'slate',
    'hint' => null,
    'href' => null,
])

@php
    $accents = [
        'blue' => 'text-blue-600',
        'green' => 'text-green-600',
        'emerald' => 'text-emerald-600',
        'indigo' => 'text-indigo-600',
        'cyan' => 'text-cyan-600',
        'rose' => 'text-rose-600',
        'purple' => 'text-purple-600',
        'amber' => 'text-amber-600',
        'orange' => 'text-orange-600',
        'slate' => 'text-slate-700',
    ];
    $valueColor = $accents[$accent] ?? 'text-slate-700';
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" wire:navigate @endif
    class="block rounded-xl bg-white p-4 ring-1 ring-slate-200 {{ $href ? 'transition hover:ring-blue-300 hover:shadow-sm' : '' }}">
    <div class="flex items-start justify-between">
        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">{{ $label }}</p>
        @if ($hint)
            <span class="rounded-full bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-400">{{ $hint }}</span>
        @endif
    </div>
    <p class="mt-2 text-2xl font-bold tabular-nums {{ $value === null ? 'text-slate-300' : $valueColor }}">
        {{ $value === null ? '—' : $value }}
    </p>
</{{ $tag }}>
