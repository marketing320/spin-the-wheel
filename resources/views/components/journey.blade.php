@props(['current' => 1])
@php
    $steps = ['Email', 'Verify', 'Profile', 'Spin'];
@endphp
<div class="mb-6">
    <ol class="flex items-center justify-center gap-2 text-xs font-bold sm:gap-3">
        @foreach ($steps as $i => $label)
            @php $n = $i + 1; $done = $n < $current; $active = $n === $current; @endphp
            <li class="flex items-center gap-2" @if ($active) aria-current="step" @endif>
                <span @class([
                    'grid h-9 w-9 place-items-center rounded-lg border-2 border-slate-900 font-display text-xs',
                    'bg-brand-500 text-white pixel-shadow' => $active,
                    'bg-grass-500 text-slate-900' => $done,
                    'border-slate-400! bg-white text-slate-600' => ! $active && ! $done,
                ])>@if ($done)<i data-lucide="check" class="h-4 w-4"></i>@else{{ $n }}@endif</span>
                <span @class([
                    'sr-only font-display sm:not-sr-only',
                    'text-slate-900' => $active,
                    'text-slate-600' => ! $active,
                ])>{{ $label }}{{ $done ? ' (done)' : '' }}</span>
                @unless ($loop->last)
                    <span aria-hidden="true" @class(['ml-1 h-1 w-5 sm:w-8', 'bg-grass-500' => $done, 'bg-slate-400' => ! $done])></span>
                @endunless
            </li>
        @endforeach
    </ol>
    <p class="mt-4 text-center text-sm font-bold text-slate-700 sm:hidden" aria-hidden="true">Step {{ $current }} of {{ count($steps) }}: {{ $steps[$current - 1] }}</p>
</div>
