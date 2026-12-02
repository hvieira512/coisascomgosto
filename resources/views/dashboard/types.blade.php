@extends('layouts.dashboard')

@section('page_title', 'Tipos e materiais')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Catálogo', 'title' => 'Tipos e materiais',
    'countId' => 'type-count', 'buttonId' => 'new-type', 'buttonLabel' => 'Novo tipo'])

<div class="row g-4">
    <div class="col-xl-8">
        <div class="dash-rows-head" aria-hidden="true" style="--dash-cols: var(--type-cols)">
            <span></span><span>Tipo</span><span>Sem fotografia</span><span>Peças</span><span></span>
        </div>
        <ul class="dash-rows" id="type-rows" style="--dash-cols: var(--type-cols)">
            @include('dashboard.components.rows-skeleton', ['rows' => 5])
        </ul>
        <p class="dash-note"><x-icon name="info"/>A fotografia vem de uma peça do tipo, a mesma que a
            loja mostra. O desenho fica no lugar dela enquanto a peça não tiver fotografia.</p>
    </div>

    <div class="col-xl-4">
        <section class="card dash-panel" aria-labelledby="materials-title">
            <header class="d-flex justify-content-between align-items-baseline gap-2">
                <h2 class="dash-panel-title" id="materials-title">Materiais</h2>
                <span class="fs-7 text-body-secondary" id="material-count"></span>
            </header>

            <div id="material-rows" class="mb-3"><x-skeleton :rows="3"/></div>

            <form id="material-form">
                <label class="form-label" for="material-name">Novo material</label>
                <div class="d-flex gap-2">
                    <input class="form-control" id="material-name" required maxlength="180" placeholder="Cortiça">
                    <button class="btn btn-secondary" type="submit">Adicionar</button>
                </div>
            </form>
            <p class="help mb-0">Uma peça pode juntar mais do que um material, por isso a soma pode
                passar do número de peças.</p>
        </section>
    </div>
</div>

@include('dashboard.components.modal', ['id' => 'newTypeModal', 'title' => 'Novo tipo', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'editTypeModal', 'title' => 'Editar tipo', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'deleteTypeModal', 'title' => 'Apagar este tipo?', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'editMaterialModal', 'title' => 'Mudar o nome do material', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'deleteMaterialModal', 'title' => 'Apagar este material?', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/types/main.js"></script>
@endsection
