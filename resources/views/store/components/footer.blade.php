@php
    $talk = array_filter([
        ['WhatsApp', 'message-circle', $contact->whatsapp, $contact->whatsappUrl(), true],
        ['E-mail', 'mail', $contact->email, $contact->email ? 'mailto:'.$contact->email : null, false],
    ], fn ($way) => $way[3]);
    $follow = array_filter([
        ['Instagram', 'brand-instagram', \App\Support\Format::socialHandle($contact->instagram_url), $contact->instagram_url, true],
        ['Facebook', 'brand-facebook', \App\Support\Format::socialHandle($contact->facebook_url), $contact->facebook_url, true],
    ], fn ($way) => $way[3]);
    $legal = [
        ['Início', route('store.home', absolute: false)],
        ['Peças', route('store.products', absolute: false)],
        ['Área reservada', auth()->check() ? route('dashboard.home', absolute: false) : route('login', absolute: false)],
    ];
    $compact = $__env->hasSection('compact_footer');
@endphp

<footer class="store-footer" id="contacts">
    <div class="container">
        @unless ($compact)
        <div class="row gy-4 gx-lg-5 pb-4 pb-lg-5">
            <div class="col-lg-4">
                <a class="d-inline-flex align-items-center gap-2 gap-lg-3 store-footer-brand"
                   href="{{ route('store.home', absolute: false) }}">
                    <img src="/static/img/logo.png" alt="" width="48" height="48" class="store-logo">
                    <span>Coisas com Gosto</span>
                </a>
                <p class="fs-7 text-body-secondary mt-2 mb-3 mb-lg-4">Viana do Castelo · feito à mão</p>
                @if ($contact->address)
                <p class="store-footer-address mb-0">{{ $contact->address }}</p>
                @endif
                @if ($contact->maps_url)
                <a class="d-inline-flex align-items-center gap-1 fw-bold store-footer-map" href="{{ $contact->maps_url }}" target="_blank" rel="noopener">
                    Ver no mapa <x-icon name="external-link" class="icon-sm"/>
                    <span class="visually-hidden">(abre noutra janela)</span>
                </a>
                @endif
            </div>

            @foreach (['Fale connosco' => $talk, 'Siga-nos' => $follow] as $heading => $ways)
            @if ($ways)
            <div class="col-lg-4">
                <h2 class="eyebrow mb-2">{{ $heading }}</h2>
                <div class="list-rows gap-2">
                    @foreach ($ways as [$label, $icon, $value, $href, $external])
                    <a class="list-row" href="{{ $href }}"@if ($external) target="_blank" rel="noopener"@endif>
                        <span class="disc disc-md disc-calm"><x-icon :name="$icon"/></span>
                        <span class="list-row-body">
                            <span class="list-row-sub">{{ $label }}</span>
                            <span class="list-row-title text-truncate">{{ $value }}</span>
                        </span>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
            @endforeach
        </div>
        @endunless

        <div @class(['store-footer-legal', 'is-compact' => $compact])>
            <p class="mb-0">© {{ date('Y') }} {{ $compact && $contact->address ? "Coisas com Gosto · {$contact->address}" : 'Coisas com Gosto' }}</p>

            <nav class="d-flex flex-wrap column-gap-4" aria-label="rodapé">
                @foreach ($legal as [$label, $href])
                <a href="{{ $href }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </div>
</footer>
