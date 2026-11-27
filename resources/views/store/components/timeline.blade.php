@php $one = count($events) === 1; @endphp

<section class="section pb-5 bg-body-secondary" id="events">
    <div class="container">
        {{-- A rail of one promises a sequence that is not there: the one fair is a
             card beside the heading instead. --}}
        <div @if ($one) class="row gy-4 gx-lg-5 align-items-center" @endif>
            <header class="{{ $one ? 'col-lg-5' : 'mb-4' }}">
                <p class="eyebrow">Percurso</p>
                <h2 class="h2 mb-3">Onde já estivemos</h2>
                <p class="text-body-secondary measure mb-0">
                    Feiras, mercados e mostras onde levámos as nossas peças.
                </p>
            </header>

            @if ($one)
            @php
                $start = $events[0]->starts_on;
                $end = $events[0]->ends_on;
                $month = fn ($date) => $date->locale('pt')->translatedFormat('F');
                $days = $start->day.($end && ! $end->isSameDay($start) ? ' – '.$end->day : '');
                $when = $end && ! $end->isSameMonth($start)
                    ? $month($start).($end->year === $start->year ? '' : " de {$start->year}").' – '.$month($end)." de {$end->year}"
                    : $month($start)." de {$start->year}";
            @endphp
            <div class="col-lg-7">
                <div class="card event-card p-4 p-lg-5">
                    <p class="event-days font-display mb-1">{{ $days }}</p>
                    <p class="eyebrow">{{ $when }}</p>
                    @include('store.components.event', ['event' => $events[0]])
                </div>
            </div>
            @else
            <div class="timeline-shell">
                <button class="disc rail-arrow rail-arrow-start" type="button"
                        data-timeline-prev aria-label="Eventos anteriores" hidden>
                    <span class="icon"><i class="fa-solid fa-chevron-left"></i></span>
                </button>

                <ol class="drag-rail timeline" id="timeline" tabindex="0"
                    aria-label="Cronologia de eventos, arraste para o lado">
                    @foreach ($events as $event)
                    <li class="timeline-entry">
                        <div class="timeline-marker" aria-hidden="true"></div>

                        <div class="timeline-body">
                            <p class="timeline-date">
                                {{ \App\Support\Format::eventDates($event->starts_on, $event->ends_on) }}
                            </p>
                            @include('store.components.event', ['event' => $event])
                        </div>
                    </li>
                    @endforeach
                </ol>

                <button class="disc rail-arrow rail-arrow-end" type="button"
                        data-timeline-next aria-label="Eventos seguintes" hidden>
                    <span class="icon"><i class="fa-solid fa-chevron-right"></i></span>
                </button>
            </div>
            @endif
        </div>
    </div>
</section>
