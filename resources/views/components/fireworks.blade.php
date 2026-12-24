@props(['live' => false])
{{-- Fireworks over the stage backdrop: still, or (live) bursting and fading in
     turn. Decorative; positions and timing are in app.css. --}}
<div @class(['fireworks', 'fireworks-live' => $live]) aria-hidden="true">@foreach (range(1, 5) as $i)<span></span>@endforeach</div>
