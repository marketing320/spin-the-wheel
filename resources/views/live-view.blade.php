<x-layouts.screen title="Live View" js-entry="resources/js/spin/live-view.js">
    <x-live.stage :campaign="$campaign ?? null" :segments="$segments" :settings="$settings" :queue="$queue" />
</x-layouts.screen>
