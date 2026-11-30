<h3 class="event-name">
    @if ($event->url)
    <a href="{{ $event->url }}" target="_blank" rel="noopener">{{ $event->name }}</a>
    @else
    {{ $event->name }}
    @endif
</h3>

@if ($event->location)
<p class="event-place"><x-icon name="map-pin" class="icon-sm"/>{{ $event->location }}</p>
@endif

@if ($event->description)
<p class="mb-0">{{ $event->description }}</p>
@endif
