{{-- Drawn with $image null into a <template>, which gallery.js fills on a change of colour. --}}
<div @class(['carousel-item', 'active' => $position === 0])>
    <img @class(['fade-in' => $position === 0]) src="{{ $image?->url }}" alt="{{ $image?->alt }}"
         @if ($image?->width) width="{{ $image->width }}" height="{{ $image->height }}" @endif
         @if ($position) loading="lazy" @endif>
</div>
