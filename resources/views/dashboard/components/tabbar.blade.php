@php
    $tabs = [
        ['Início', 'dashboard.home', 'house'],
        ['Peças', 'dashboard.products', 'package'],
        ['Cores', 'dashboard.colors', 'palette'],
        ['Colecções', 'dashboard.collections', 'layers'],
    ];
    $more = [
        ['Tipos e materiais', 'dashboard.types', 'shapes'],
        ['Eventos', 'dashboard.events', 'calendar'],
        ['Contactos', 'dashboard.contacts', 'contact-round'],
    ];
    $inMore = collect($more)->contains(fn ($link) => request()->routeIs($link[1]));
@endphp

{{-- Below lg: the four sections used most, and the rest in a sheet. --}}
<nav class="dash-tabbar d-lg-none" aria-label="Painel">
    @foreach ($tabs as [$label, $route, $icon])
    <a class="dash-tab @if (request()->routeIs($route)) active @endif" href="{{ route($route, absolute: false) }}"
       @if (request()->routeIs($route)) aria-current="page" @endif>
        <span class="dash-tab-icon"><x-icon :name="$icon"/></span>{{ $label }}
    </a>
    @endforeach
    <button class="dash-tab @if ($inMore) active @endif" type="button" id="moreToggle"
            data-bs-toggle="offcanvas" data-bs-target="#moreSheet" aria-controls="moreSheet"
            aria-haspopup="dialog">
        <span class="dash-tab-icon"><x-icon name="ellipsis"/></span>Mais
    </button>
</nav>

<div class="offcanvas offcanvas-bottom d-lg-none" id="moreSheet" tabindex="-1" aria-labelledby="moreSheetTitle">
    <div class="offcanvas-header">
        <h2 class="offcanvas-title h3 mb-0" id="moreSheetTitle">Mais</h2>
        <button class="btn-close" type="button" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
    </div>
    <div class="offcanvas-body pt-0">
        <div class="list-rows mb-3">
            @foreach ($more as [$label, $route, $icon])
            <a class="list-row" href="{{ route($route, absolute: false) }}"
               @if (request()->routeIs($route)) aria-current="page" @endif>
                <span class="disc disc-md disc-calm"><x-icon :name="$icon"/></span>
                <span class="list-row-body list-row-title">{{ $label }}</span>
                <x-icon name="chevron-right"/>
            </a>
            @endforeach
            <a class="list-row" href="{{ route('store.home', absolute: false) }}">
                <span class="disc disc-md disc-calm"><x-icon name="external-link"/></span>
                <span class="list-row-body list-row-title">Ver a loja</span>
                <x-icon name="chevron-right"/>
            </a>
        </div>
        @include('dashboard.components.account')
    </div>
</div>
