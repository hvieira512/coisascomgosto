@php
    $latest = $editions->first();
    $tag = $latest->tag($today);
@endphp
<li class="col">
    <article class="card h-100 event-card">
        <div class="event-card-head">
            <div class="event-card-title">
                <h3 class="event-name">
                    @if ($latest->url)
                    <a href="{{ $latest->url }}" target="_blank" rel="noopener">{{ $latest->seriesName() }}</a>
                    @else
                    {{ $latest->seriesName() }}
                    @endif
                </h3>
                @if ($latest->town())
                <p class="event-place mb-0">{{ $latest->town() }}</p>
                @endif
            </div>
            @if ($editions->count() > 1)
            <span class="event-times"><x-icon name="repeat" class="icon-sm"/>{{ $editions->count() }} vezes</span>
            @endif
        </div>
        <ul class="list-unstyled event-years mt-auto">
            @foreach ($editions->reverse() as $edition)
            <li class="event-year @if ($loop->last) event-year-latest @endif">{{ \App\Support\Format::shortMonth($edition->starts_on) }} {{ $edition->starts_on->year }}</li>
            @endforeach
            @if ($tag)
            <li class="event-tag @if ($latest->isRunning($today)) event-tag-running @endif">{{ $tag }}</li>
            @endif
        </ul>
        @include('store.components.event-photos')
    </article>
</li>
