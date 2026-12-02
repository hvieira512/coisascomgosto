{{-- One piece in the hero's stack; only the front card is focusable. --}}
@php($photo = $piece->coverVariant()->images->first())
<a class="showcase-card" href="{{ route('store.product', $piece->id, false) }}" data-slot="{{ $slot }}" draggable="false"
   @if ($slot > 0) tabindex="-1" aria-hidden="true" @endif>
    <img src="{{ $photo->url }}" alt="{{ $photo->alt ?: $piece->name }}" width="800" height="1000"
         @if ($slot === 0) fetchpriority="high" @else loading="lazy" @endif>
</a>
