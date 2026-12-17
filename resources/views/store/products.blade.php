@extends('layouts.store')

@section('page_title', 'Peças')
@section('description', 'Peças feitas à mão, por encomenda. O preço depende do tamanho e das cores: pergunte-nos e respondemos com gosto.')

@php($groups = [
    ['key' => 'collection_id', 'label' => 'Coleção', 'facet' => 'collections'],
    ['key' => 'type_id', 'label' => 'Tipo', 'facet' => 'types'],
    ['key' => 'material_id', 'label' => 'Material', 'facet' => 'materials'],
])

@section('content')
<section class="section catalogue" id="catalogue">
    <div class="container">
        <header class="catalogue-head">
            <p class="eyebrow eyebrow-accent">Catálogo</p>
            <h1 class="store-heading">Tudo o que fazemos</h1>
            <p class="lead-text-sm measure-wide mt-2 mb-0">
                Peças feitas à mão, por encomenda. O preço depende do tamanho e das cores: pergunte-nos e respondemos com gosto.
            </p>
        </header>

        <div class="catalogue-body">
            <aside class="filters" aria-label="Filtros">
                <div class="offcanvas-lg offcanvas-bottom" id="catalogue-filters" tabindex="-1"
                     aria-labelledby="catalogue-filters-title">
                    <div class="offcanvas-header d-lg-none">
                        <h2 class="offcanvas-title" id="catalogue-filters-title">Filtros</h2>
                        <button class="btn-close" type="button" data-bs-dismiss="offcanvas"
                                data-bs-target="#catalogue-filters" aria-label="Fechar filtros"></button>
                    </div>

                    <div class="offcanvas-body filters-body">
                        <div class="filters-head d-none d-lg-flex">
                            <h2 class="filters-title">Filtros</h2>
                            <button class="btn btn-link filters-clear" type="button" id="clear-filters" data-clear-filters hidden>
                                Limpar filtros
                            </button>
                        </div>

                        <div class="filters-search">
                            <label class="visually-hidden" for="filter-search">Procurar</label>
                            <div class="field-icon">
                                <x-icon name="search"/>
                                <input id="filter-search" class="form-control" type="search"
                                       placeholder="Procurar uma peça" autocomplete="off">
                            </div>
                        </div>

                        <div id="filter-groups">
                            @foreach ($groups as $group)
                                <div class="filter-group" data-group="{{ $group['key'] }}">
                                    <button class="filter-group-toggle" type="button" id="filter-{{ $group['facet'] }}-label"
                                            data-bs-toggle="collapse" data-bs-target="#filter-{{ $group['facet'] }}"
                                            aria-expanded="true" aria-controls="filter-{{ $group['facet'] }}">
                                        {{ $group['label'] }}
                                        <x-icon name="chevron-down" class="icon-sm"/>
                                    </button>
                                    <div class="collapse show" id="filter-{{ $group['facet'] }}">
                                        <div class="filter-options placeholder-glow" role="group"
                                             aria-labelledby="filter-{{ $group['facet'] }}-label"
                                             data-filter-group="{{ $group['key'] }}" data-facet="{{ $group['facet'] }}">
                                            @foreach ([8, 6, 7] as $width)
                                                <span class="filter-entry-skeleton" aria-hidden="true">
                                                    <span class="placeholder col-{{ $width }}"></span>
                                                    <span class="placeholder col-1"></span>
                                                </span>
                                            @endforeach
                                            {{-- Hidden until the counts are in, so the skeleton gives way to the final list rather than to every option and then a cull. --}}
                                            @foreach ($options[$group['key']] as $item)
                                                <label class="filter-entry" hidden>
                                                    <input class="form-check-input" type="checkbox"
                                                           data-filter-group="{{ $group['key'] }}" data-filter-value="{{ $item->id }}"
                                                           data-filter-label="{{ $item->name }}">
                                                    <span class="filter-name">{{ $item->name }}</span>
                                                    <span class="filter-count tabular"></span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="filters-foot d-lg-none">
                        <button class="btn btn-link" type="button" data-clear-filters disabled>Limpar tudo</button>
                        <button class="btn btn-primary flex-fill" type="button" data-bs-dismiss="offcanvas"
                                data-bs-target="#catalogue-filters" id="filters-show">Ver as peças</button>
                    </div>
                </div>
            </aside>

            <div class="catalogue-main">
                <div class="catalogue-toolbar">
                    <button class="btn btn-secondary bg-white d-lg-none" type="button" id="filters-open"
                            data-bs-toggle="offcanvas" data-bs-target="#catalogue-filters"
                            aria-controls="catalogue-filters">
                        <x-icon name="sliders-horizontal"/>
                        <span>Filtros</span>
                        <span class="badge rounded-pill text-bg-primary" id="filters-chosen" hidden></span>
                    </button>

                    <p id="result-count" class="result-count tabular" role="status" tabindex="-1"></p>

                    <div class="btn-group view-toggle" role="group" aria-label="Mostrar as peças em">
                        <input class="btn-check" type="radio" name="catalogue-view" id="view-grid" value="grid" checked>
                        <label class="btn" for="view-grid"><x-icon name="layout-grid"/><span>Grelha</span></label>
                        <input class="btn-check" type="radio" name="catalogue-view" id="view-list" value="list">
                        <label class="btn" for="view-list"><x-icon name="list"/><span>Lista</span></label>
                    </div>

                    <div class="type-pills d-lg-none" id="type-pills" role="group" aria-label="Tipo">
                        @foreach ([5, 6, 7, 6] as $width)
                            <span class="type-pill type-pill-skeleton placeholder" style="width: {{ $width }}rem" aria-hidden="true"></span>
                        @endforeach
                    </div>
                </div>

                <ul id="active-filters" class="active-filters list-unstyled" aria-label="Filtros escolhidos" hidden></ul>

                {{-- Served full so the page doesn't jump when the pieces arrive; products.js copies a card to draw later skeletons. --}}
                <div id="product-results" class="arrive row row-cols-2 row-cols-xl-3 g-2 g-lg-3" aria-busy="true">
                    @for ($i = 0; $i < 12; $i++)
                        <div class="col" aria-hidden="true">
                            <div class="photo-card product-card product-skeleton placeholder-glow h-100">
                                <span class="photo-card-media placeholder"></span>
                                <span class="photo-card-name"><span class="placeholder col-8"></span></span>
                                <span class="photo-card-sub product-card-type"><span class="placeholder col-4"></span></span>
                                <span class="product-card-sets"><span class="placeholder skeleton-pill"></span></span>
                            </div>
                        </div>
                    @endfor
                </div>

                <div id="grid-empty" class="card empty-state" hidden>
                    <span class="disc disc-lg disc-calm"><x-icon name="search-x"/></span>
                    <h2 class="h3" data-empty-message></h2>
                    <p class="mb-0" data-empty-hint></p>
                    <div class="d-flex flex-column flex-lg-row gap-2 mt-3 align-self-stretch align-self-lg-start">
                        <button class="btn btn-primary" type="button" data-clear-filters hidden>Ver todas as peças</button>
                        <button class="btn btn-primary" type="button" id="results-retry" hidden>Tentar outra vez</button>
                        @if ($contact->whatsappUrl())
                        <a class="btn btn-secondary bg-white" id="empty-ask" href="{{ $contact->whatsappUrl() }}" target="_blank" rel="noopener" hidden>
                            <x-icon name="message-circle"/><span>Perguntar no WhatsApp</span>
                        </a>
                        @endif
                    </div>
                </div>

                <nav id="pagination" class="mt-4 mt-lg-5 d-flex flex-column align-items-center" aria-label="Páginas" hidden>
                    <ul class="pagination mb-0" id="page-list"></ul>
                    <p class="page-status tabular" id="page-status"></p>
                </nav>
            </div>
        </div>
    </div>
</section>
@endsection

{{-- The pieces wait on a chain four imports deep; fetching every link at once saves about half a second on a slow phone. --}}
@section('head')
@foreach (['core/api.js', 'core/html.js', 'core/color-set.js', 'core/placeholder.js', 'store/filters.js', 'store/track.js', 'store/catalogue/cards.js', 'store/catalogue/facets.js', 'store/catalogue/pagination.js', 'store/catalogue/type-pills.js'] as $module)
<link rel="modulepreload" href="/static/js/{{ $module }}">
@endforeach
@endsection

@section('page_scripts')
<script type="module" src="/static/js/store/products.js"></script>
@endsection
