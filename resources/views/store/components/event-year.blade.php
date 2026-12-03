{{-- One year of a series. A year with photographs is a button that shows them, the one shown
     pressed; without photographs anywhere, the newest year is marked instead. --}}
@if ($edition->photos->isNotEmpty())
<li><button type="button" class="event-year" data-event-year aria-controls="event-photos-{{ $edition->id }}"
            aria-pressed="{{ $edition->is($showing) ? 'true' : 'false' }}">{{ $label }}</button></li>
@else
<li @class(['event-year', 'event-year-latest' => ! $showing && $loop->last])>{{ $label }}</li>
@endif
