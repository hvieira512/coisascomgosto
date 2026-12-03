@isset($options)
<label class="dash-filter">
    <span class="dash-filter-label">{{ $label }}</span>
    <select id="{{ $id }}" name="{{ $name }}">
        @foreach ($options as [$value, $text])
        <option value="{{ $value }}">{{ $text }}</option>
        @endforeach
    </select>
    <x-icon name="chevron-down" class="icon-sm"/>
</label>
@else
<label class="dash-filter dash-filter-search">
    <x-icon name="search"/>
    <span class="visually-hidden">{{ $label }}</span>
    <input type="search" id="{{ $id }}" name="{{ $name }}" placeholder="{{ $placeholder ?? '' }}">
</label>
@endisset
