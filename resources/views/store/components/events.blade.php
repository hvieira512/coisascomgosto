@php $month = fn ($date) => $date->locale('pt')->translatedFormat('F'); @endphp

<div id="events">
    @if ($upcoming->isNotEmpty())
    <section class="container store-band @if ($past->isEmpty()) store-band-last @endif"
             id="events-upcoming" aria-labelledby="h-events-upcoming">
        <div class="row gy-4 gx-lg-5 @if ($upcoming->count() === 1) align-items-lg-center @endif">
            <header class="col-lg-5">
                <p class="eyebrow eyebrow-accent">Agenda</p>
                <h2 class="store-heading mb-2" id="h-events-upcoming">Próximos eventos</h2>
                <p class="lead-text-sm measure mb-0">Onde pode ver as nossas peças ao vivo, e levá-las consigo.</p>
            </header>

            <ol class="col-lg-7 list-unstyled d-grid gap-3 mb-0">
                @foreach ($upcoming as $event)
                @php
                    $start = $event->starts_on;
                    $end = $event->ends_on;
                    $days = $start->day.($end && ! $end->isSameDay($start) ? '–'.$end->day : '');
                    $when = $end && ! $end->isSameMonth($start)
                        ? $month($start).($end->year === $start->year ? '' : " de {$start->year}").' – '.$month($end)." de {$end->year}"
                        : $month($start)." de {$start->year}";
                @endphp
                <li>
                    <article class="card event-card">
                        <div class="event-date">
                            <p class="event-days tabular mb-0">{{ $days }}</p>
                            <p class="event-month mb-0">{{ $when }}</p>
                        </div>
                        <div>
                            @if ($start->toDateString() <= $today)
                            <span class="badge rounded-pill bg-success-subtle text-success-emphasis mb-2">A decorrer</span>
                            @endif
                            @include('store.components.event')
                        </div>
                    </article>
                </li>
                @endforeach
            </ol>
        </div>
    </section>
    @endif

    @if ($past->isNotEmpty())
    <section class="container store-band store-band-last" id="events-past" aria-labelledby="h-events-past">
        <div class="row gy-4 gx-lg-5">
            <header class="col-lg-5">
                <p class="eyebrow eyebrow-accent">Percurso</p>
                <h2 class="store-heading mb-2" id="h-events-past">Onde já estivemos</h2>
                <p class="lead-text-sm measure mb-0">Os eventos onde já levámos as nossas peças.</p>
            </header>

            <ol class="col-lg-7 list-unstyled mb-0 past-events">
                @foreach ($past as $event)
                <li class="past-event">
                    <p class="past-event-date tabular mb-0">
                        {{ \App\Support\Format::eventDates($event->starts_on, $event->ends_on) }}
                    </p>
                    <div>
                        <h3 class="past-event-name mb-0">
                            @if ($event->url)
                            <a href="{{ $event->url }}" target="_blank" rel="noopener">{{ $event->name }}</a>
                            @else
                            {{ $event->name }}
                            @endif
                        </h3>
                        @if ($event->location)
                        <p class="event-place mb-0"><x-icon name="map-pin" class="icon-sm"/>{{ $event->location }}</p>
                        @endif
                    </div>
                </li>
                @endforeach
            </ol>
        </div>
    </section>
    @endif
</div>
