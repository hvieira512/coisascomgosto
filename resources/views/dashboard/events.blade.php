@extends('layouts.dashboard')

@section('page_title', 'Feiras')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Oficina', 'title' => 'Feiras',
    'countId' => 'event-count', 'buttonId' => 'new-event', 'buttonLabel' => 'Nova feira'])

<div id="event-rows">
    <ul class="dash-rows">@include('dashboard.components.rows-skeleton', ['rows' => 2])</ul>
</div>

<section class="card mt-4 col-xl-7" id="event-store" aria-labelledby="event-store-title" hidden>
    <div class="card-body">
        <h2 class="h3 mb-1" id="event-store-title">Na loja</h2>
        <p class="fs-7 text-body-secondary">Com uma feira, a loja mostra-a em cartão. A partir de
            duas, em linha do tempo que se arrasta.</p>
        <div class="dash-empty-inset" id="event-store-preview"></div>
    </div>
</section>

@include('dashboard.components.modal', ['id' => 'newEventModal', 'title' => 'Nova feira', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'editEventModal', 'title' => 'Editar feira', 'size' => ''])
@include('dashboard.components.modal', ['id' => 'deleteEventModal', 'title' => 'Apagar esta feira?', 'size' => ''])
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/events/main.js"></script>
@endsection
