@php
    $groups = [
        '' => [['Início', 'dashboard.home', 'house']],
        'Catálogo' => [
            ['Peças', 'dashboard.products', 'package'],
            ['Tipos e materiais', 'dashboard.types', 'shapes'],
            ['Cores e conjuntos', 'dashboard.colors', 'palette'],
            ['Colecções', 'dashboard.collections', 'layers'],
        ],
        'Oficina' => [
            ['Eventos', 'dashboard.events', 'calendar'],
            ['Contactos', 'dashboard.contacts', 'contact-round'],
        ],
    ];
@endphp

{{-- From lg. Below it the tab bar and its "Mais" sheet carry the same links. --}}
<aside class="dash-rail d-none d-lg-flex flex-column" aria-label="Secções do painel">
    <a class="dash-brand d-flex align-items-center gap-3 text-decoration-none"
       href="{{ route('dashboard.home', absolute: false) }}">
        <img src="/static/img/logo.png" alt="" width="40" height="40">
        <span>
            <span class="d-block dash-brand-name">Coisas com Gosto</span>
            <span class="d-block fs-8 text-body-secondary fw-medium">Painel</span>
        </span>
    </a>

    <nav class="nav nav-pills flex-column dash-rail-nav" aria-label="Painel">
        @foreach ($groups as $head => $links)
        @if ($head)<p class="dash-rail-group">{{ $head }}</p>@endif
        @foreach ($links as [$label, $route, $icon])
        <a class="nav-link @if (request()->routeIs($route)) active @endif"
           href="{{ route($route, absolute: false) }}"
           @if (request()->routeIs($route)) aria-current="page" @endif>
            <x-icon :name="$icon"/>{{ $label }}
        </a>
        @endforeach
        @endforeach
    </nav>

    <div class="mt-auto">
        <a class="btn btn-link dash-rail-store" href="{{ route('store.home', absolute: false) }}">
            <x-icon name="external-link"/>Ver a loja
        </a>

        @include('dashboard.components.account')
    </div>
</aside>
