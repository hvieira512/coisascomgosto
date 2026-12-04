@php($latest = $editions->first())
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
                @if ($latest->location)
                <p class="event-place mb-0">{{ $latest->location }}</p>
                @endif
            </div>
            @if ($editions->count() > 1)
            <span class="event-times"><x-icon name="repeat" class="icon-sm"/>{{ $editions->count() }} vezes</span>
            @endif
        </div>
        @php($showing = $editions->first(fn ($edition) => $edition->photos->isNotEmpty()))
        <div class="event-years-scroll mt-auto">
            <ul class="list-unstyled event-years" @if ($showing) role="tablist" @endif>
                @foreach ($editions as $edition)
                @include('store.components.event-year', ['label' => \App\Support\Format::shortMonth($edition->starts_on).' '.$edition->starts_on->year])
                @endforeach
            </ul>
        </div>
        @include('store.components.event-photos')
    </article>
</li>
