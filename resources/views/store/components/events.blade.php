@php
    $events = ($featured ?? collect())->concat($series->flatten(1));
    $since = $events->min(fn ($event) => $event->starts_on->year);
    $towns = $events->map->town()->filter()->unique()->count();
    [$shown, $more] = $series->partition(fn ($editions, $index) => $index < 6);
@endphp

<section class="container store-band store-band-last" id="events" aria-labelledby="h-events">
    <header class="events-header">
        <p class="eyebrow eyebrow-accent">Eventos</p>
        <h2 class="store-heading mb-2" id="h-events">Por onde andamos</h2>
        <p class="lead-text-sm measure mb-0">
            @if ($events->count() === 1)
            Onde levámos as peças em {{ $since }}.
            @else
            Onde levámos as peças: {{ $events->count() }} eventos desde {{ $since }}{{ $towns > 1 ? ", em {$towns} terras" : '' }}.
            @endif
        </p>
    </header>

    @if ($featured)
    @php
        $latest = $featured->first();
        $years = $featured->map(fn ($event) => $event->starts_on->year)->unique();
        $missed = collect(range($years->min(), $years->max()))->diff($years);
        $month = $featured->map(fn ($event) => $event->starts_on->month)->unique()->count() === 1
            ? $latest->starts_on->locale('pt')->translatedFormat('F') : null;
        $tag = $latest->tag($today);
    @endphp
    <article class="card events-featured" aria-labelledby="h-events-featured">
        <svg class="events-heart" viewBox="0 0 200 200" aria-hidden="true" focusable="false"><use href="/static/img/filigree.svg#heart"/></svg>
        <div class="events-featured-head">
            <div class="events-featured-title">
                <p class="events-recurs"><x-icon name="repeat" class="icon-sm"/>{{ $month ? "Em {$month}, desde {$years->min()}" : "Desde {$years->min()}" }}</p>
                <h3 class="events-featured-name" id="h-events-featured">
                    @if ($latest->url)
                    <a href="{{ $latest->url }}" target="_blank" rel="noopener">{{ $latest->seriesName() }}</a>
                    @else
                    {{ $latest->seriesName() }}
                    @endif
                </h3>
                @if ($latest->location)
                <p class="event-place mb-0"><x-icon name="map-pin" class="icon-sm"/>{{ $latest->location }}</p>
                @endif
            </div>
            <p class="events-count"><span class="events-count-number tabular">{{ $featured->count() }}</span> edições, desde {{ $years->min() }}</p>
        </div>
        <ul class="list-unstyled event-years" aria-label="Anos em que estivemos">
            @foreach (range($years->min(), $years->max()) as $year)
            @if ($missed->contains($year))
            <li class="event-year event-year-missed" aria-hidden="true">{{ $year }}</li>
            @else
            <li class="event-year @if ($loop->last) event-year-latest @endif">{{ $year }}</li>
            @endif
            @endforeach
            @if ($tag)
            <li class="event-tag @if ($latest->isRunning($today)) event-tag-running @endif">{{ $tag }}</li>
            @endif
        </ul>
        @if ($missed->isNotEmpty())
        <p class="events-missed">{{ $missed->count() === 1 ? 'Só falhámos' : 'Falhámos' }} {{ $missed->join(', ', ' e ') }}.</p>
        @endif
        @include('store.components.event-photos', ['editions' => $featured])
    </article>
    @endif

    @if ($shown->isNotEmpty())
    <ul class="list-unstyled row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-0">
        @foreach ($shown as $editions)
        @include('store.components.event')
        @endforeach
    </ul>
    @endif

    @if ($more->isNotEmpty())
    <details class="events-more">
        <summary class="btn btn-secondary bg-white">
            Ver mais {{ $more->count() }} {{ $more->count() === 1 ? 'evento' : 'eventos' }}
            <x-icon name="chevron-down"/>
        </summary>
        <ul class="list-unstyled row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3 mb-0">
            @foreach ($more as $editions)
            @include('store.components.event')
            @endforeach
        </ul>
    </details>
    @endif

    @if ($events->contains(fn ($event) => $event->photos->isNotEmpty()))
    <link rel="stylesheet" href="/static/photoswipe/photoswipe.css">
    <script type="module" src="/static/js/store/event-photos.js"></script>
    @endif
</section>
