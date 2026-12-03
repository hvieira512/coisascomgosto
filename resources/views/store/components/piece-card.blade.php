{{-- A piece in the scrolling row under the hero: photograph, type, colourways. --}}
@use('App\Support\TypeIcons')
@php($cover = $piece->coverVariant())
@php($photo = $cover->images->first())
@php($sets = $piece->variants->count())
<li class="piece-row-item">
    <a class="piece-card" href="{{ route('store.product', $piece->id, false) }}">
        <span class="piece-card-media">
            <img class="piece-card-photo fade-in" src="{{ $photo->url }}" alt="" width="400" height="400" loading="lazy">
            @if ($piece->isNew())<span class="badge-new">Novo</span>@endif
        </span>
        <span class="piece-card-body">
            <span class="piece-card-head">
                <span class="disc disc-sm disc-calm piece-card-disc"><x-icon :name="TypeIcons::for($piece->type->icon, $piece->type->name)"/></span>
                <span class="piece-card-titles">
                    <span class="piece-card-name" title="{{ $piece->name }}">{{ $piece->name }}</span>
                    <span class="piece-card-type">{{ $piece->type->name }}</span>
                </span>
            </span>
            <span class="piece-card-colors">
                {{-- The colourway in the photograph first. --}}
                @foreach ($piece->variants->sortBy(fn ($variant) => $variant->isNot($cover))->take(4) as $variant)
                <span class="piece-card-swatch">@include('store.components.swatches', ['colorSet' => $variant->colorSet])</span>
                @endforeach
                <span class="piece-card-count">{{ $sets }} {{ $sets === 1 ? 'cor' : 'cores' }}</span>
            </span>
        </span>
    </a>
</li>
