@extends('layouts.dashboard')

@section('page_title', 'Peças')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Catálogo', 'title' => 'Peças',
    'countId' => 'product-count', 'buttonId' => 'new-product', 'buttonLabel' => 'Nova peça'])

<form class="dash-filters" id="product-filters" role="search" aria-label="Filtrar peças">
    @include('dashboard.components.filter', ['id' => 'filter-q', 'name' => 'q', 'label' => 'Pesquisar',
        'placeholder' => 'Nome da peça'])
    @include('dashboard.components.filter', ['id' => 'filter-type', 'name' => 'type_id', 'label' => 'Tipo',
        'options' => [['', 'Todos']]])
    @include('dashboard.components.filter', ['id' => 'filter-collection', 'name' => 'collection_id', 'label' => 'Coleção',
        'options' => [['', 'Todas']]])
    @include('dashboard.components.filter', ['id' => 'filter-photos', 'name' => 'photos', 'label' => 'Fotografias',
        'options' => [['', 'Todas'], ['none', 'Sem fotografia'], ['some', 'Com fotografia']]])
    <button class="btn btn-link" id="filter-clear" type="button" data-clear-filters hidden>Limpar filtros</button>
    <span class="dash-filters-note d-none d-lg-inline" id="product-shown" aria-live="polite"></span>
</form>

<div class="table-responsive dash-table-wrap">
    <table class="table table-hover align-middle dash-table">
        <thead><tr>
            <th scope="col"><span class="visually-hidden">Fotografia</span></th><th scope="col">Peça</th>
            <th scope="col">Conjuntos de cor</th><th scope="col">Coleções</th><th scope="col">Fotografias</th>
            <th scope="col"><span class="visually-hidden">Acções</span></th>
        </tr></thead>
        <tbody class="arrive" id="product-list">@include('dashboard.components.rows-skeleton', ['columns' => 6])</tbody>
    </table>
</div>

{{-- d-flex on the inner element: on the nav itself it outranks [hidden]. --}}
<nav id="product-pager" aria-label="Páginas" hidden>
    <div class="dash-pager">
        <span id="pager-label"></span>
        <span class="d-flex gap-2">
            <button class="btn btn-icon" id="pager-prev" type="button" aria-label="Página anterior">
                <x-icon name="chevron-left"/>
            </button>
            <button class="btn btn-icon" id="pager-next" type="button" aria-label="Página seguinte">
                <x-icon name="chevron-right"/>
            </button>
        </span>
    </div>
</nav>

@include('dashboard.components.modal', ['id' => 'newProductModal', 'title' => 'Nova peça', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'editProductModal', 'title' => 'Editar peça'])
@include('dashboard.components.modal', ['id' => 'deleteProductModal', 'title' => 'Apagar esta peça?', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/products/main.js"></script>
@endsection
