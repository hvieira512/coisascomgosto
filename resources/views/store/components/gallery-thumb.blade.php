{{-- Drawn with $image null into a <template>, which gallery.js fills on a change of colour. --}}
<button @class(['strip-thumb', 'active' => $position === 0]) type="button"
        data-bs-target="#gallery" data-bs-slide-to="{{ $position }}" aria-label="Ver imagem {{ $position + 1 }}"
        @if ($position === 0) aria-current="true" @endif>
    <img src="{{ $image?->url }}" alt="{{ $image?->alt }}" loading="lazy">
</button>
