@extends('layouts.dashboard')

@section('page_title', 'Início')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Painel',
    'title' => 'Olá, '.auth()->user()->username, 'subtitle' => 'O que os visitantes andam a ver.'])

<section class="dash-todo mb-3" id="todo" aria-labelledby="todo-title" hidden></section>

@php
    $stats = [
        ['products', 'package', 'dashboard.products'],
        ['color_sets', 'palette', 'dashboard.colors'],
        ['collections', 'layers', 'dashboard.collections'],
        ['colors', null, 'dashboard.colors'],
    ];
@endphp
<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3" id="catalogue-line">
    @foreach ($stats as [$key, $icon, $route])
    <div class="col">
        <a class="dash-stat" href="{{ route($route, absolute: false) }}" data-stat="{{ $key }}">
            @if ($icon)
            <span class="disc disc-md disc-calm"><x-icon :name="$icon"/></span>
            @else
            <span class="dash-stat-dots" data-stat-dots aria-hidden="true"></span>
            @endif
            <span class="min-w-0"><b class="placeholder-glow"><span class="placeholder col-6"></span></b><span data-stat-label></span></span>
        </a>
    </div>
    @endforeach
</div>

<section class="card mb-3" aria-labelledby="totals-title">
    <div class="card-body">
        <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
            <div>
                <h2 class="h3 mb-1" id="totals-title">O que aconteceu na loja</h2>
                <p class="fs-7 text-body-secondary mb-0" id="window-line">&nbsp;</p>
            </div>
            <div class="nav nav-pills dash-periods" role="group" aria-label="Período">
                <button class="nav-link" type="button" data-days="7" aria-pressed="false">7 dias</button>
                <button class="nav-link" type="button" data-days="30" aria-pressed="false">30 dias</button>
                <button class="nav-link" type="button" data-days="90" aria-pressed="false">90 dias</button>
            </div>
        </header>
        <div id="totals"><x-skeleton :rows="2"/></div>
    </div>
</section>

<div class="row g-3">
    <div class="col-lg-7">
        <section class="card h-100" aria-labelledby="most-viewed-title">
            <div class="card-body">
                <header class="d-flex justify-content-between align-items-baseline gap-2 mb-2">
                    <h2 class="h3 mb-0" id="most-viewed-title">Peças mais abertas</h2>
                    <span class="fs-8 text-body-secondary">aberturas · pedidos</span>
                </header>
                <div id="most-viewed"><x-skeleton :rows="3"/></div>
            </div>
        </section>
    </div>

    <div class="col-lg-5 d-flex flex-column gap-3">
        <section class="card" aria-labelledby="asked-title">
            <div class="card-body">
                <h2 class="h3 mb-1" id="asked-title">O que perguntam</h2>
                <p class="fs-7 text-body-secondary mb-3">As cores em que pedem as peças.</p>
                <div id="asked-colors"><x-skeleton :rows="2"/></div>
            </div>
        </section>

        <section class="card" aria-labelledby="filters-title">
            <div class="card-body">
                <h2 class="h3 mb-2" id="filters-title">Filtros mais usados</h2>
                <div id="top-filters"><x-skeleton :rows="2"/></div>
            </div>
        </section>
    </div>
</div>
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/home.js"></script>
@endsection
