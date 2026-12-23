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
                    'grid h-9 w-9 place-items-center rounded-full border-2 font-display text-sm',
                    'border-gold-300 bg-cherry-500 text-white lift' => $active,
                    'border-gold-300 bg-gold-300 text-ink' => $done,
                    'border-line-strong bg-panel text-muted' => ! $active && ! $done,
                ])>@if ($done)<i data-lucide="check" class="h-4 w-4"></i>@else{{ $n }}@endif</span>
                <span @class([
                    'sr-only font-display sm:not-sr-only',
                    'text-heading' => $active,
                    'text-muted' => ! $active,
                ])>{{ $label }}{{ $done ? ' (done)' : '' }}</span>
                @unless ($loop->last)
                    <span aria-hidden="true" @class(['ml-1 h-0.5 w-5 sm:w-8', 'bg-gold-300' => $done, 'bg-line-strong' => ! $done])></span>
                @endunless
            </li>
        @endforeach
    </ol>
    <p class="mt-4 text-center text-sm font-bold text-body sm:hidden" aria-hidden="true">Step {{ $current }} of {{ count($steps) }}: {{ $steps[$current - 1] }}</p>
</div>
