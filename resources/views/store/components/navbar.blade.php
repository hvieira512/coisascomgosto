<nav class="navbar navbar-expand-lg store-nav" aria-label="navegação principal">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 gap-lg-3 me-0"
           href="{{ route('store.home', absolute: false) }}">
            <img src="/static/img/logo.png" alt="" width="40" height="40" class="store-logo">
            <span class="store-wordmark">Coisas com Gosto</span>
        </a>

        <button class="btn btn-calm btn-icon d-lg-none" type="button"
                data-bs-toggle="offcanvas" data-bs-target="#store-nav"
                aria-controls="store-nav" aria-label="Abrir menu">
            <x-icon name="menu"/>
        </button>

        {{-- On a phone, a sheet that drops over the navbar with its own header where
             the navbar's stands, so only the menu icon seems to turn into the cross. --}}
        <div id="store-nav" class="offcanvas offcanvas-top store-menu" tabindex="-1" aria-label="Menu">
            <div class="offcanvas-header container">
                <span class="d-flex align-items-center gap-2" aria-hidden="true">
                    <img src="/static/img/logo.png" alt="" width="40" height="40" class="store-logo">
                    <span class="store-wordmark">Coisas com Gosto</span>
                </span>
                <button class="btn btn-calm btn-icon store-menu-close ms-auto" type="button"
                        data-bs-dismiss="offcanvas" aria-label="Fechar menu">
                    <x-icon name="x"/>
                </button>
            </div>
            <div class="offcanvas-body container">
                <ul class="navbar-nav nav-pills ms-auto">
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
    </div>
</nav>
