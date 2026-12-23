<x-layouts.screen title="Front View" js-entry="resources/js/spin/live-view.js" manifest="manifest-front-view.json">
    <x-live.stage :campaign="$campaign ?? null" :segments="$segments" :settings="$settings" :queue="$queue">
        {{-- Idle full-screen slideshow of admin-uploaded images (/admin/front-view).
             live-view.js shows it while idle and swaps to the stage the instant a
             spin starts. Empty when disabled, in which case the wheel idles. --}}
        <div id="idle-slideshow" class="hidden fixed inset-0 z-30 flex-col items-center justify-center bg-night-950">
            @foreach ($settings['front_view_images'] as $index => $url)
                <img src="{{ $url }}" alt="" class="idle-slide absolute inset-0 h-full w-full object-contain opacity-0 transition-opacity duration-1000 ease-in-out" data-index="{{ $index }}">
            @endforeach
        </div>
    </x-live.stage>
</x-layouts.screen>
