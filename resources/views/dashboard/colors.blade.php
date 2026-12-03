@extends('layouts.dashboard')

@section('page_title', 'Cores e conjuntos')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Catálogo', 'title' => 'Cores e conjuntos',
    'countId' => 'set-count', 'buttonId' => 'new-set', 'buttonLabel' => 'Novo conjunto',
    'subtitle' => 'Um conjunto é a combinação em que uma peça se faz.'])

<div class="row g-4">
    <div class="col-xl-8">
        <form class="dash-filters" id="set-filters" role="search" aria-label="Filtrar conjuntos">
            @include('dashboard.components.filter', ['id' => 'set-filter-q', 'name' => 'q', 'label' => 'Pesquisar',
                'placeholder' => 'Nome do conjunto'])
            @include('dashboard.components.filter', ['id' => 'set-filter-collection', 'name' => 'collection_id',
                'label' => 'Coleção', 'options' => [['', 'Todas']]])
            @include('dashboard.components.filter', ['id' => 'set-filter-pieces', 'name' => 'pieces', 'label' => 'Peças',
                'options' => [['', 'Todos'], ['none', 'Sem peças'], ['some', 'Com peças']]])
            <button class="btn btn-link" id="set-filter-clear" type="button" data-clear-filters hidden>Limpar filtros</button>
        </form>

        <div class="table-responsive dash-table-wrap">
            <table class="table table-hover align-middle dash-table">
                <thead><tr>
                    <th scope="col">Conjunto</th><th scope="col">Coleções</th><th scope="col">Peças</th>
                    <th scope="col"><span class="visually-hidden">Acções</span></th>
                </tr></thead>
                <tbody class="arrive" id="set-rows">@include('dashboard.components.rows-skeleton', ['columns' => 4])</tbody>
            </table>
        </div>
    </div>

    <div class="col-xl-4">
        <section class="card dash-panel" aria-labelledby="colors-title">
            <header class="d-flex justify-content-between align-items-baseline gap-2">
                <h2 class="dash-panel-title" id="colors-title">Cores</h2>
                <span class="fs-7 text-body-secondary" id="color-count"></span>
            </header>

            <div id="color-rows" class="mb-3"><x-skeleton :rows="3"/></div>

            <form id="color-form">
                <label class="form-label" for="color-name">Nova cor</label>
                <div class="d-flex gap-2 mb-2">
                    <input class="dash-swatch-input" type="color" id="color-hex" name="hex" value="#4472C4"
                           aria-label="Escolher a cor">
                    <input class="form-control" id="color-name" name="name" required maxlength="180" placeholder="Nome">
                </div>
                <button class="btn btn-secondary w-100" type="submit">Adicionar cor</button>
            </form>
            <p class="help mb-0">O círculo abre o selector de cor. Cada cor pode entrar em vários conjuntos.</p>
        </section>
    </div>
</div>

@include('dashboard.components.modal', ['id' => 'formModal', 'title' => 'Novo conjunto'])
@include('dashboard.components.modal', ['id' => 'colorModal', 'title' => 'Editar cor', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'confirmModal', 'title' => '', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/colors/main.js"></script>
@endsection
