@extends('layouts.dashboard')

@section('page_title', 'Colecções')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Catálogo', 'title' => 'Colecções',
    'countId' => 'collection-count', 'buttonId' => 'new-collection', 'buttonLabel' => 'Nova colecção'])

<div class="dash-rows-head" aria-hidden="true" style="--dash-cols: var(--collection-cols)">
    <span>Capa</span><span>Colecção</span><span>Conjuntos de cor</span><span>Peças</span><span></span><span></span>
</div>
<ul class="dash-rows" id="collection-rows" style="--dash-cols: var(--collection-cols)">
    @include('dashboard.components.rows-skeleton')
</ul>

<p class="dash-note"><x-icon name="info"/>A capa representa a colecção no catálogo. Toque no
    quadrado tracejado para escolher uma.</p>

@include('dashboard.components.modal', ['id' => 'newCollectionModal', 'title' => 'Nova colecção'])
@include('dashboard.components.modal', ['id' => 'editCollectionModal', 'title' => 'Editar colecção'])
@include('dashboard.components.modal', ['id' => 'deleteCollectionModal', 'title' => 'Apagar esta colecção?', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/collections/main.js"></script>
@endsection
