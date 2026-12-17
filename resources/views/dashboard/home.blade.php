@extends('layouts.dashboard')

@section('page_title', 'Início')

@section('content')
@php
    $greeting = match (true) {
        $now->hour >= 6 && $now->hour < 12 => 'Bom dia',
        $now->hour >= 12 && $now->hour < 20 => 'Boa tarde',
        default => 'Boa noite',
    };
@endphp
@include('dashboard.components.page-head', ['eyebrow' => ucfirst($now->locale('pt')->translatedFormat('l, j \d\e F')),
    'title' => $greeting, 'subtitle' => 'Eis o que se passou na loja.'])

{{-- The good news first; nothing at all in a week without one. --}}
@if ($asked['count'])
<section class="dash-todo is-calm mb-3" id="asked-week" aria-labelledby="asked-week-title">
    <span class="disc disc-lg"><x-icon name="message-circle" class="icon-lg"/></span>
    <div class="flex-grow-1 min-w-0">
        <h2 class="h3" id="asked-week-title">{{ $asked['count'] === 1 ? '1 pedido de informação' : $asked['count'].' pedidos de informação' }} esta semana</h2>
        @if ($asked['piece'])
        <p class="mb-0">A peça por que mais perguntam: {{ $asked['piece'] }}@if ($asked['colour']), em {{ $asked['colour'] }}@endif.</p>
        @endif
    </div>
</section>
@endif

{{-- What the shop is missing, each linked to its fix. Drawn here rather than by home.js: it sits
     above everything, so arriving late it pushed the whole page down. --}}
@php
    $pieces = $unphotographed;
    $covers = $uncovered->count();
@endphp
@if ($pieces || $covers)
<section class="dash-todo mb-3" id="todo" aria-labelledby="todo-title">
    <span class="disc disc-lg"><x-icon name="image-off" class="icon-lg"/></span>
    <div class="flex-grow-1 min-w-0" style="flex-basis: 20rem">
        <p class="fs-7 mb-1">Por fazer</p>
        @if ($pieces)
        <h2 class="h3" id="todo-title">{{ $pieces === 1 ? $firstUnphotographed.' ainda não tem fotografia' : $pieces.' peças ainda não têm fotografia' }}</h2>
        <p class="mb-0">Na loja {{ $pieces === 1 ? 'aparece' : 'aparecem' }} com o desenho do tipo.@if ($covers)
            {{ $uncovered->join(', ', ' e ') }} também {{ $covers === 1 ? 'está' : 'estão' }} sem capa.@endif</p>
        @else
        <h2 class="h3" id="todo-title">{{ $covers === 1 ? $uncovered->first().' ainda não tem capa' : $covers.' coleções ainda não têm capa' }}</h2>
        <p class="mb-0">No catálogo {{ $covers === 1 ? 'aparece' : 'aparecem' }} sem fotografia.</p>
        @endif
    </div>
    <div class="d-flex flex-wrap gap-3">
        @if ($pieces)<a href="/dashboard/products?fotos=none">{{ $pieces === 1 ? 'Fotografar a peça' : 'Fotografar as peças' }}</a>@endif
        @if ($covers)<a href="/dashboard/collections">Ver coleções</a>@endif
    </div>
</section>
@else
<section class="dash-todo is-calm mb-3" id="all-done" aria-labelledby="all-done-title">
    <span class="disc disc-lg"><x-icon name="check" class="icon-lg"/></span>
    <div class="flex-grow-1 min-w-0">
        <p class="fs-7 mb-1">Tudo em dia</p>
        <h2 class="h3" id="all-done-title">Todas as peças têm fotografia e todas as coleções têm capa</h2>
        <p class="mb-0">Quando houver algo por fazer, aparece aqui.</p>
    </div>
</section>
@endif

@php
    $stats = [
        ['products', 'package', 'dashboard.products', 'peças'],
        ['color_sets', 'palette', 'dashboard.colors', 'conjuntos de cor'],
        ['collections', 'layers', 'dashboard.collections', 'coleções'],
        ['colors', null, 'dashboard.colors', 'cores'],
    ];
@endphp
{{-- The labels are there from the first paint so the tiles keep their height; home.js sets the singular. --}}
<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3" id="catalogue-line">
    @foreach ($stats as [$key, $icon, $route, $label])
    <div class="col">
        <a class="dash-stat" href="{{ route($route, absolute: false) }}" data-stat="{{ $key }}">
            @if ($icon)
            <span class="disc disc-md disc-calm"><x-icon :name="$icon"/></span>
            @else
            <span class="swatch-set" aria-hidden="true">@foreach ($swatches as $hex)<span class="swatch swatch-lg" style="background:{{ $hex }}"></span>@endforeach</span>
            @endif
            <span class="min-w-0"><b class="placeholder-glow"><span class="placeholder col-6"></span></b><span data-stat-label>{{ $label }}</span></span>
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
            <div class="nav nav-pills dash-periods" role="radiogroup" aria-label="Período">
                @foreach ([7, 30, 90] as $days)
                <input class="btn-check" type="radio" name="days" id="days-{{ $days }}" value="{{ $days }}" autocomplete="off">
                <label class="nav-link" for="days-{{ $days }}">{{ $days }} dias</label>
                @endforeach
            </div>
        </header>
        {{-- Shaped like the figures home.js draws, sparkline included, so nothing below moves when they come. --}}
        <div class="arrive row row-cols-2 row-cols-md-3 row-cols-xl-5 g-2" id="totals">
            @for ($i = 0; $i < 5; $i++)
            <div class="col" aria-hidden="true">
                <div class="dash-figure placeholder-glow">
                    <span class="fs-7"><span class="placeholder col-8"></span></span>
                    <b class="dash-figure-value"><span class="placeholder col-4"></span></b>
                    <span class="d-block mt-auto pt-3"><span class="d-block" style="height: 36px"></span></span>
                </div>
            </div>
            @endfor
        </div>
        <dl class="dash-defs row row-cols-1 row-cols-md-3 g-2 mb-0" id="totals-defs">
            <div class="col"><dt>Visita</dt><dd>Alguém a abrir a loja. Conta uma vez por visita.</dd></div>
            <div class="col"><dt>Abertura</dt><dd>A página de uma peça. Também uma vez por visita.</dd></div>
            <div class="col"><dt>Pedido</dt><dd>Um clique em «Perguntar por esta peça».</dd></div>
        </dl>
        <p class="dash-defs mb-0 text-body-secondary" id="totals-none" hidden>Ainda não há nada registado.
            A contagem começa quando alguém visitar a loja.</p>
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
