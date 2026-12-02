@extends('layouts.dashboard')

@section('page_title', 'Eventos')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Oficina', 'title' => 'Eventos',
    'countId' => 'event-count', 'buttonId' => 'new-event', 'buttonLabel' => 'Novo evento'])

<div id="event-rows">
    <ul class="dash-rows">@include('dashboard.components.rows-skeleton', ['rows' => 2])</ul>
</div>

<section class="card mt-4 col-xl-7" id="event-store" aria-labelledby="event-store-title" hidden>
    <div class="card-body">
        <h2 class="h3 mb-1" id="event-store-title">Na loja</h2>
        <p class="fs-7 text-body-secondary">Todos aparecem na página inicial, em «Por onde andamos».
            Os anos do mesmo evento juntam-se quando o nome é igual tirando o número romano
            do início, como em «XXIV Exposição…» e «XXV Exposição…».</p>
        <div class="dash-empty-inset" id="event-store-preview"></div>
    </div>
</section>

@include('dashboard.components.modal', ['id' => 'newEventModal', 'title' => 'Novo evento', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'editEventModal', 'title' => 'Editar evento', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'deleteEventModal', 'title' => 'Apagar este evento?', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/events/main.js"></script>
@endsection
