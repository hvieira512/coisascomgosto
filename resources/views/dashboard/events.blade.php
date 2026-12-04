@extends('layouts.dashboard')

@section('page_title', 'Eventos')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Atelier', 'title' => 'Eventos',
    'countId' => 'event-count', 'buttonId' => 'new-event', 'buttonLabel' => 'Novo evento'])

<div id="event-rows">
    <div class="table-responsive dash-table-wrap">
        <table class="table align-middle dash-table">
            <tbody>@include('dashboard.components.rows-skeleton', ['rows' => 2])</tbody>
        </table>
    </div>
</div>

<section class="card mt-4 col-xl-7" id="event-store" aria-labelledby="event-store-title" hidden>
    <div class="card-body">
        <h2 class="h3 mb-1" id="event-store-title">Na loja</h2>
        <p class="fs-7 text-body-secondary">Todos aparecem na página inicial, em «Por onde andamos».
            Os anos do mesmo evento juntam-se quando o nome é igual tirando o número romano
            do início, como em «XXIV Exposição…» e «XXV Exposição…».</p>
        <div class="event-preview" id="event-store-preview"></div>
    </div>
</section>

@include('dashboard.components.modal', ['id' => 'formModal', 'title' => 'Novo evento', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'confirmModal', 'title' => '', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/events/main.js"></script>
@endsection
