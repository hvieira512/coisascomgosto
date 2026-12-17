{{-- From lg. Below it the tab bar and its "Mais" sheet carry the same links. --}}
<aside class="dash-rail d-none d-lg-flex flex-column" aria-label="Secções do painel">
    <a class="dash-brand d-flex align-items-center gap-3 text-decoration-none"
       href="{{ route('dashboard.home', absolute: false) }}">
        <img src="/static/img/logo.png" alt="" width="40" height="40" class="store-logo">
        <span>
            <span class="d-block dash-brand-name">Coisas com Gosto</span>
            <span class="d-block fs-8 text-body-secondary fw-medium">Painel</span>
        </span>
    </a>

    <nav class="nav nav-pills flex-column dash-rail-nav" aria-label="Painel">
        @foreach (collect($nav)->groupBy(3) as $group => $links)
        @if ($group)<p class="dash-rail-group">{{ $group }}</p>@endif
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
