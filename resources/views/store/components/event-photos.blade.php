{{-- A row of thumbnails per year, the year shown first being $showing; its year button
     (event-year.blade.php) shows another. The lightbox gets that year's photographs only. --}}
@foreach ($editions as $edition)
@continue($edition->photos->isEmpty())
@php
    $photos = $edition->photos->map(fn ($photo) => [
        'url' => $photo->url, 'alt' => $photo->alt ?? $edition->photoAlt(), 'width' => $photo->width, 'height' => $photo->height,
    ]);
    $more = $photos->count() - 4;
@endphp
<ul class="list-unstyled event-photos" id="event-photos-{{ $edition->id }}" data-event-photos='@json($photos)'
    aria-label="Fotografias de {{ $edition->starts_on->year }}" @unless ($edition->is($showing)) hidden @endunless>
    @foreach ($photos->take(4) as $photo)
    <li>
        <a class="event-photo" href="{{ $photo['url'] }}" data-photo-index="{{ $loop->index }}">
            <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" width="64" height="64" loading="lazy" decoding="async">
            @if ($loop->last && $more > 0)
            <span class="event-photo-more"><span aria-hidden="true">+{{ $more }}</span><span class="visually-hidden">e mais {{ $more }} {{ $more === 1 ? 'fotografia' : 'fotografias' }}</span></span>
            @endif
        </a>
    </li>
    @endforeach
</ul>
@endforeach
