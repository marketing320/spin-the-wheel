@props(['title', 'subtitle' => null])
{{-- The page title itself is the <h1> in the admin top bar. --}}
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    @if ($subtitle)<p class="max-w-2xl text-sm text-slate-700">{{ $subtitle }}</p>@endif
    <div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>
</div>
