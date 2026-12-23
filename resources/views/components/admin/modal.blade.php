@props(['show' => false, 'title' => '', 'closes' => 'showModal'])
{{-- `closes` is the Livewire boolean this modal's close button and Esc reset. --}}
@if ($show)
    <div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-night-950/80 p-4"
         x-data @keydown.escape.window="if (! document.querySelector('.swal2-container')) $wire.set('{{ $closes }}', false)">
        <div class="card my-8 w-full max-w-lg" role="dialog" aria-modal="true" aria-label="{{ $title }}">
            <div class="mb-5 flex items-center justify-between gap-4">
                <h3 class="text-lg font-bold leading-snug text-heading">{{ $title }}</h3>
                <button type="button" wire:click="$set('{{ $closes }}', false)" aria-label="Close" class="-mr-2 grid h-11 w-11 shrink-0 place-items-center rounded-lg text-body hover:bg-raised hover:text-heading"><i data-lucide="x" class="h-5 w-5"></i></button>
            </div>
            {{ $slot }}
        </div>
    </div>
@endif
