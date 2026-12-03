@extends('layouts.dashboard')

@section('page_title', 'Coleções')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Catálogo', 'title' => 'Coleções',
    'countId' => 'collection-count', 'buttonId' => 'new-collection', 'buttonLabel' => 'Nova coleção'])

<div class="table-responsive dash-table-wrap">
    <table class="table table-hover align-middle dash-table">
        <thead><tr>
            <th scope="col">Capa</th><th scope="col">Coleção</th><th scope="col">Conjuntos de cor</th><th scope="col">Peças</th>
            <th scope="col"><span class="visually-hidden">Estado</span></th><th scope="col"><span class="visually-hidden">Acções</span></th>
        </tr></thead>
        <tbody class="arrive" id="collection-rows">@include('dashboard.components.rows-skeleton', ['columns' => 6])</tbody>
    </table>
</div>

<p class="dash-note"><x-icon name="info"/>A capa representa a coleção no catálogo. Toque no
    quadrado tracejado para escolher uma.</p>

@include('dashboard.components.modal', ['id' => 'formModal', 'title' => 'Nova coleção'])
@include('dashboard.components.modal', ['id' => 'confirmModal', 'title' => '', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/collections/main.js"></script>
@endsection
