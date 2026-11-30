@extends('layouts.store')

@section('page_title', 'Peças')
@section('description', 'Peças feitas à mão por encomenda. Preços sob consulta: fale connosco e dizemos-lhe tudo.')

@php($lead = 'Peças feitas à mão por encomenda. Preços sob consulta: fale connosco e dizemos-lhe tudo.')

@section('content')
{{-- One page, two states: the collections first, then a collection's pieces
     (or all of them) in the same place. catalogue.js sets data-view. --}}
<section class="section catalogue" id="catalogue" data-view="collections" data-lead="{{ $lead }}">
    <div class="container">
        <header class="catalogue-head">
            <nav id="grid-crumbs" class="mb-2 mb-lg-3" aria-label="Onde está" hidden>
                <a class="back-pill" href="{{ route('store.products', absolute: false) }}" data-crumb-collections>
                    <x-icon name="chevron-left" class="icon-sm"/>Colecções
                </a>
            </nav>

            <p class="eyebrow eyebrow-accent" data-only="collections">Catálogo</p>

            <div class="d-lg-flex align-items-end justify-content-between gap-4">
                <div>
                    <h1 class="store-title" id="catalogue-title">Tudo o que fazemos</h1>
                    <p class="lead-text-sm measure-wide mt-2 mb-0" id="catalogue-lead">{{ $lead }}</p>
                </div>
                <p id="result-count" class="result-count tabular" role="status"></p>
            </div>

            <button class="btn btn-secondary bg-white w-100 mt-3 d-lg-none" type="button" id="filters-open"
                    data-bs-toggle="offcanvas" data-bs-target="#catalogue-filters"
                    aria-controls="catalogue-filters">
                <x-icon name="sliders-horizontal"/>
                <span>Filtros</span>
                <span class="badge rounded-pill text-bg-primary" id="filters-chosen" hidden></span>
            </button>
        </header>

        <div class="catalogue-body">
            <aside class="filters">
                <div class="offcanvas-lg offcanvas-bottom" id="catalogue-filters" tabindex="-1"
                     aria-labelledby="catalogue-filters-title">
                    <div class="offcanvas-header d-lg-none">
                        <h2 class="offcanvas-title" id="catalogue-filters-title">Filtros</h2>
                        <button class="btn-close" type="button" data-bs-dismiss="offcanvas"
                                data-bs-target="#catalogue-filters" aria-label="Fechar filtros"></button>
                    </div>

                    <div class="offcanvas-body filters-body">
                        <div class="filters-intro" data-only="collections">
                            <h2 class="filters-title">Já sabe o que procura?</h2>
                            <p class="fs-7 text-body-secondary mb-0">
                                Procure ou escolha um tipo ou material: vê logo as peças, sem passar pelas colecções.
                            </p>
                        </div>

                        <div class="filters-head" data-only="pieces">
                            <h2 class="filters-title mb-0">Filtros</h2>
                            <button id="clear-filters" class="btn btn-link fs-7 px-1" type="button" data-clear-filters disabled>
                                Limpar tudo
                            </button>
                        </div>

                        <div class="filters-search">
                            <label class="form-label" for="filter-search">Procurar</label>
                            <div class="field-icon">
                                <x-icon name="search"/>
                                <input id="filter-search" class="form-control" type="search"
                                       placeholder="Procurar uma peça" autocomplete="off">
                            </div>
                        </div>

                        <div class="filters-facets" id="filter-groups">
                            <fieldset class="mb-4">
                                <legend class="form-label">Tipo</legend>
                                <div class="filter-options" data-filter-group="type_id" data-endpoint="/api/product-types/" data-collection-key="product_types" data-facet="types"></div>
                            </fieldset>

                            <fieldset class="mb-0">
                                <legend class="form-label">Material</legend>
                                <div class="filter-options" data-filter-group="material_id" data-endpoint="/api/materials/" data-collection-key="materials" data-facet="materials"></div>
                            </fieldset>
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
                <header class="mb-3 mb-lg-4" data-only="collections" id="collections-head">
                    <h2 class="collections-title">Ou comece por uma colecção</h2>
                    <p class="lead-text-sm mb-0">Peças agrupadas pelo motivo que as une.</p>
                </header>

                <div id="collection-grid" class="row row-cols-2 row-cols-lg-3 g-2 g-lg-3" hidden></div>

                <div id="product-grid" class="row row-cols-2 row-cols-lg-3 g-2 g-lg-3"></div>

                <div id="grid-empty" class="card empty-state" hidden>
                    <span class="disc disc-lg disc-calm"><x-icon name="search-x"/></span>
                    <h2 class="h3" data-empty-message>Nenhuma peça corresponde aos filtros escolhidos.</h2>
                    <p class="mb-0">Tire um filtro ou procure por outra palavra.</p>
                </div>

                <nav id="pagination" class="mt-4 mt-lg-5 d-flex justify-content-center" aria-label="Páginas" hidden>
                    <ul class="pagination mb-0" id="page-list"></ul>
                </nav>
            </div>
        </div>
    </div>
</section>
@endsection

@section('page_scripts')
<script type="module" src="/static/js/store/products.js"></script>
@endsection
