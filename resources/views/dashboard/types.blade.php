@extends('layouts.dashboard')

@section('page_title', 'Tipos e materiais')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Catálogo', 'title' => 'Tipos e materiais',
    'countId' => 'type-count', 'buttonId' => 'new-type', 'buttonLabel' => 'Novo tipo'])

<div class="row g-4">
    <div class="col-xl-8">
        <div class="table-responsive dash-table-wrap">
            <table class="table table-hover align-middle dash-table">
                <thead><tr>
                    <th scope="col"><span class="visually-hidden">Fotografia</span></th><th scope="col">Tipo</th>
                    <th scope="col">Sem fotografia</th><th scope="col">Peças</th><th scope="col"><span class="visually-hidden">Acções</span></th>
                </tr></thead>
                <tbody class="arrive" id="type-rows">@include('dashboard.components.rows-skeleton', ['columns' => 5])</tbody>
            </table>
        </div>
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
                    <input class="form-control" id="material-name" name="name" required maxlength="180" placeholder="Cortiça">
                    <button class="btn btn-secondary" type="submit">Adicionar</button>
                </div>
            </form>
            <p class="help mb-0">Uma peça pode juntar mais do que um material, por isso a soma pode
                passar do número de peças.</p>
        </section>
    </div>
</div>

@include('dashboard.components.modal', ['id' => 'formModal', 'title' => 'Novo tipo', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'confirmModal', 'title' => '', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/types/main.js"></script>
@endsection
