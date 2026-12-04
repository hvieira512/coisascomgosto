{{-- A row of up to five framed photographs per year, the year shown first being $showing; its year pill
     (event-year.blade.php) shows another. The lightbox gets that year's photographs only. --}}
@if ($showing)
<div class="tab-content">
    @foreach ($editions as $edition)
    @continue($edition->photos->isEmpty())
    @php
        $photos = $edition->photos->map(fn ($photo) => [
            'url' => $photo->url, 'alt' => $photo->alt ?? $edition->photoAlt(), 'width' => $photo->width, 'height' => $photo->height,
        ]);
        $more = $photos->count() - 5;
    @endphp
    <div @class(['tab-pane', 'active' => $edition->is($showing)]) id="event-photos-{{ $edition->id }}">
        <ul class="list-unstyled event-photos" data-event-photos='@json($photos)' aria-label="Fotografias de {{ $edition->starts_on->year }}">
            @foreach ($photos->take(5) as $photo)
            <li>
                <a class="event-photo" href="{{ $photo['url'] }}" data-photo-index="{{ $loop->index }}">
                    <img src="{{ $photo['url'] }}" alt="{{ $photo['alt'] }}" width="320" height="400" loading="lazy" decoding="async">
                    @if ($loop->last && $more > 0)
                    <span class="event-photo-more"><span aria-hidden="true">+{{ $more }}</span><span class="visually-hidden">e mais {{ $more }} {{ $more === 1 ? 'fotografia' : 'fotografias' }}</span></span>
                    @endif
                </a>
            </li>
            @endforeach
        </ul>
    </div>
    @endforeach
</div>
@endif
