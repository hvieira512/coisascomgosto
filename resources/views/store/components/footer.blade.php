@php
    $talk = array_filter([
        ['WhatsApp', 'message-circle', $contact->whatsapp, $contact->whatsappUrl(), true],
        ['E-mail', 'mail', $contact->email, $contact->email ? 'mailto:'.$contact->email : null, false],
        ['E-mail', 'mail', $contact->second_email, $contact->second_email ? 'mailto:'.$contact->second_email : null, false],
    ], fn ($way) => $way[3]);
    $follow = array_filter([
        ['Instagram', 'brand-instagram', \App\Support\Format::socialHandle($contact->instagram_url), $contact->instagram_url, true],
        ['Facebook', 'brand-facebook', \App\Support\Format::socialHandle($contact->facebook_url), $contact->facebook_url, true],
    ], fn ($way) => $way[3]);
    // DL 7/2004, art. 10: who sells, their NIF and where. A blank stays out.
    $seller = implode(' · ', array_filter([
        'CoisasComGosto®',
        $contact->seller_name,
        $contact->seller_nif ? 'NIF '.$contact->seller_nif : null,
        $contact->address,
    ]));
    $legal = [
        ['Encomendas e condições', route('store.terms', absolute: false), false],
        ['Privacidade', route('store.privacy', absolute: false), false],
        ['Livro de Reclamações', 'https://www.livroreclamacoes.pt/', true],
        ['Livro de Elogios', 'https://www.livroreclamacoes.pt/Pedido/ElogioSugestao', true],
    ];
    $site = [
        ['Início', route('store.home', absolute: false)],
        ['Peças', route('store.products', absolute: false)],
        ['Área reservada', auth()->check() ? route('dashboard.home', absolute: false) : route('login', absolute: false)],
    ];
@endphp

<footer class="store-footer" id="contacts">
    <div class="container">
        <div class="row gy-4 gx-lg-5 pb-4 pb-lg-5">
            <div class="col-lg-4">
                <a class="d-inline-flex align-items-center gap-2 store-footer-head store-footer-brand"
                   href="{{ route('store.home', absolute: false) }}">
                    <img src="/static/img/logo.png" alt="" width="44" height="44" class="store-logo">
                    <span>
                        <span class="d-block">Coisas com Gosto</span>
                        <span class="d-block fs-7 fw-normal text-body-secondary">Viana do Castelo · feito à mão</span>
                    </span>
                </a>
                @if ($contact->address)
                <div class="list-rows">
                    <{{ $contact->maps_url ? 'a' : 'div' }} class="list-row"@if ($contact->maps_url) href="{{ $contact->maps_url }}" target="_blank" rel="noopener"@endif>
                        <span class="disc disc-md disc-calm"><x-icon name="map-pin"/></span>
                        <span class="list-row-body">
                            <span class="list-row-sub">Morada</span>
                            <span class="list-row-title">{{ $contact->address }}</span>
                            @if ($contact->maps_url)<span class="visually-hidden">(abre noutra janela)</span>@endif
                        </span>
                        @if ($contact->maps_url)
                        <x-icon name="external-link" class="icon-sm"/>
                        @endif
                    </{{ $contact->maps_url ? 'a' : 'div' }}>
                </div>
                @endif
            </div>

            @foreach (['Fale connosco' => $talk, 'Siga-nos' => $follow] as $heading => $ways)
            @if ($ways)
            <div class="col-lg-4">
                <h2 class="eyebrow store-footer-head">{{ $heading }}</h2>
                <div class="list-rows gap-2">
                    @foreach ($ways as [$label, $icon, $value, $href, $external])
                    <a class="list-row" href="{{ $href }}"@if ($external) target="_blank" rel="noopener"@endif>
                        <span class="disc disc-md disc-calm"><x-icon :name="$icon"/></span>
                        <span class="list-row-body">
                            <span class="list-row-sub">{{ $label }}</span>
                            {{-- A long handle wraps after a dot rather than losing its end. --}}
                            <span class="list-row-title text-break">{!! str_replace('.', '.<wbr>', e($value)) !!}</span>
                        </span>
                    </a>
                    @endforeach
                </div>
            </div>
            @endif
            @endforeach
        </div>

        <div class="store-footer-legal">
            <div>
                <h2 class="eyebrow mb-0" id="footer-legal">Informação legal</h2>
                <p class="mb-0">{{ $seller }}</p>
            </div>

            <nav class="store-footer-links" aria-labelledby="footer-legal">
                @foreach ($legal as [$label, $href, $external])
                <a href="{{ $href }}"@if ($external) target="_blank" rel="noopener"@endif>
                    {{ $label }}@if ($external)<x-icon name="external-link" class="icon-sm ms-1"/><span class="visually-hidden">(abre noutra janela)</span>@endif
                </a>
                @endforeach
            </nav>
        </div>

        <div class="store-footer-legal">
            <p class="mb-0">© {{ date('Y') }} Coisas com Gosto</p>

            <nav class="d-flex flex-wrap column-gap-4" aria-label="rodapé">
                @foreach ($site as [$label, $href])
                <a href="{{ $href }}">{{ $label }}</a>
                @endforeach
            </nav>
        </div>
    </div>
</footer>
