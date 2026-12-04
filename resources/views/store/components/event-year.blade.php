{{-- One year of a series. A year with photographs is a Bootstrap pill that shows them, the one
     shown active; without photographs anywhere, the newest year is marked instead. --}}
@if ($edition->photos->isNotEmpty())
<li><button type="button" @class(['event-year', 'active' => $edition->is($showing)]) data-bs-toggle="pill"
            data-bs-target="#event-photos-{{ $edition->id }}" aria-controls="event-photos-{{ $edition->id }}"
            aria-selected="{{ $edition->is($showing) ? 'true' : 'false' }}">{{ $label }}</button></li>
@else
<li @class(['event-year', 'event-year-latest' => ! $showing && $loop->first])>{{ $label }}</li>
@endif
