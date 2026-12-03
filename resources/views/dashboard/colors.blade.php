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

        <div class="dash-rows-head" aria-hidden="true" style="--dash-cols: var(--set-cols)">
            <span>Conjunto</span><span>Coleções</span><span>Peças</span><span></span>
        </div>
        <ul class="dash-rows" id="set-rows" style="--dash-cols: var(--set-cols)">
            @include('dashboard.components.rows-skeleton')
        </ul>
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

@include('dashboard.components.modal', ['id' => 'newSetModal', 'title' => 'Novo conjunto'])
@include('dashboard.components.modal', ['id' => 'editSetModal', 'title' => 'Editar conjunto'])
@include('dashboard.components.modal', ['id' => 'deleteSetModal', 'title' => 'Apagar este conjunto?', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'editColorModal', 'title' => 'Editar cor', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'deleteColorModal', 'title' => 'Apagar esta cor?', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/colors/main.js"></script>
@endsection
