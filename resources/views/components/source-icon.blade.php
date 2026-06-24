@props(['source', 'showLabel' => true])

@if ($source)
    <span class="flex items-center gap-2">
        <span class="flex h-7 w-7 items-center justify-center rounded-lg {{ $source->color() }}">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $source->iconPath() }}"/></svg>
        </span>
        @if ($showLabel)<span class="text-sm text-slate-600">{{ $source->label() }}</span>@endif
    </span>
@else
    <span class="text-slate-400">—</span>
@endif
