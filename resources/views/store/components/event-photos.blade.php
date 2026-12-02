@php
    $photos = $editions->flatMap(fn ($edition) => $edition->photos->map(fn ($photo) => ['url' => $photo->url, 'alt' => $photo->alt ?? $edition->photoAlt()]));
    $more = $photos->count() - 4;
@endphp
@if ($photos->isNotEmpty())
<ul class="list-unstyled event-photos" data-event-photos='@json($photos)' aria-label="Fotografias">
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
@endif
