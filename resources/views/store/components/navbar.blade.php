<nav class="navbar navbar-expand-lg store-nav" aria-label="navegação principal">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 gap-lg-3 me-0"
           href="{{ route('store.home', absolute: false) }}">
            <img src="/static/img/logo.png" alt="" width="40" height="40" class="store-logo">
            <span class="store-wordmark">Coisas com Gosto</span>
        </a>

        <button class="btn btn-calm btn-icon d-lg-none" type="button"
                data-bs-toggle="collapse" data-bs-target="#store-nav"
                aria-controls="store-nav" aria-expanded="false" aria-label="Abrir menu">
            <x-icon name="menu"/>
        </button>

        <div id="store-nav" class="collapse navbar-collapse">
            <ul class="navbar-nav nav-pills ms-auto pt-2 pt-lg-0">
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => request()->routeIs('store.home')])
                       href="{{ route('store.home', absolute: false) }}"
                       @if (request()->routeIs('store.home')) aria-current="page" @endif>Início</a>
                </li>
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => request()->routeIs('store.products', 'store.product')])
                       href="{{ route('store.products', absolute: false) }}"
                       @if (request()->routeIs('store.products', 'store.product')) aria-current="page" @endif>Peças</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="#contacts">Contactos</a>
                </li>
            </ul>
        </div>
    </div>
</nav>
