@extends('layouts.store')

{{-- The brand first: what someone searching for the shop by name sees. --}}
@section('title', 'Coisas com Gosto · Artesanato minhoto em madeira')

{{-- The shop as search engines read it: the site's name for the results, then the shop's place and ways in. --}}
@section('head')
@php
    $site = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Coisas com Gosto', 'url' => url('/')];
    $shop = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Store',
        'name' => 'Coisas com Gosto',
        'description' => 'Artesanato com alma minhota: artefactos em madeira decorados com motivos de inspiração na Filigrana, nos Bordados e nos Lenços.',
        'url' => url('/'),
        'logo' => url('/static/img/logo.png'),
        'image' => url('/static/img/hero-lid.jpg'),
        'priceRange' => 'Sob consulta',
        'address' => $contact->address ? ['@type' => 'PostalAddress', 'streetAddress' => $contact->address, 'addressCountry' => 'PT'] : null,
        'telephone' => $contact->whatsapp,
        'email' => $contact->email,
        'hasMap' => $contact->maps_url,
        'sameAs' => array_values(array_filter([$contact->instagram_url, $contact->facebook_url])) ?: null,
    ]);
@endphp
<script type="application/ld+json">@json($site)</script>
<script type="application/ld+json">@json($shop)</script>
@endsection

@section('content')
<section class="hero" aria-labelledby="h-hero" data-hero>
    {{-- Gold filigree on the canvas: around the stack and the edges, never on a photograph or behind the words. --}}
    <div class="hero-filigree" aria-hidden="true">
        <svg class="hero-heart hero-heart-1" viewBox="0 0 200 200" focusable="false"><use class="filigree-draw" href="/static/img/filigree.svg#heart"/></svg>
        <svg class="hero-heart hero-heart-2" viewBox="0 0 200 200" focusable="false"><use class="filigree-draw" href="/static/img/filigree.svg#heart"/></svg>
        <svg class="hero-heart hero-heart-3" viewBox="0 0 200 200" focusable="false"><use class="filigree-draw" href="/static/img/filigree.svg#heart"/></svg>
        <span class="hero-glint hero-glint-1"></span>
        <span class="hero-glint hero-glint-2"></span>
        <span class="hero-glint hero-glint-3"></span>
        <span class="hero-glint hero-glint-4"></span>
    </div>

    <div class="container hero-grid">
        <div class="hero-text">
            <p class="eyebrow eyebrow-accent">Viana do Castelo · feito à mão</p>
            <h1 class="store-display" id="h-hero">Artesanato com<br> alma minhota</h1>
            <p class="lead-text measure-narrow mb-0">
                Artefactos em madeira decorados com motivos de inspiração na
                Filigrana, nos Bordados e nos Lenços.
            </p>
        </div>

        @if ($stack->isNotEmpty())
        <div class="showcase" role="region" aria-roledescription="carrossel" aria-label="Peças do atelier" data-showcase>
            <div class="showcase-stage">
                <svg class="showcase-ornament" viewBox="0 0 640 640" aria-hidden="true" focusable="false">
                    <circle class="showcase-ring" cx="320" cy="320" r="286"/>
                    <use class="filigree-draw" href="/static/img/filigree.svg#scrolls"/>
                    <use class="filigree-beads" href="/static/img/filigree.svg#beads"/>
                </svg>
                <div class="showcase-deck">
                    @foreach ($stack as $piece)
                    @include('store.components.showcase-card', ['piece' => $piece, 'slot' => $loop->index])
                    @endforeach
                </div>
            </div>

            <div class="showcase-caption">
                @foreach ($stack as $piece)
                @php($variant = $piece->coverVariant())
                <a class="showcase-pill" href="{{ route('store.product', $piece->id, false) }}" @if (! $loop->first) hidden @endif>
                    @include('store.components.swatches', ['colorSet' => $variant->colorSet])
                    <span class="text-truncate">{{ $piece->name }} · {{ $variant->colorSet->name }}</span>
                </a>
                @endforeach
            </div>

            @if ($stack->count() > 1)
            <div class="showcase-controls">
                @foreach ($stack as $piece)
                <button class="showcase-dot" type="button" aria-label="Peça {{ $loop->iteration }} de {{ $loop->count }}: {{ $piece->name }}"
                        aria-current="{{ $loop->first ? 'true' : 'false' }}"><span></span></button>
                @endforeach
                <button class="btn btn-icon showcase-pause" type="button" aria-label="Pausar a montra" aria-pressed="false" hidden>
                    <x-icon name="pause" class="when-playing"/><x-icon name="play" class="when-paused"/>
                </button>
            </div>
            @endif
        </div>
        @endif

        <div class="hero-actions">
            <a class="btn btn-primary" href="{{ route('store.products', absolute: false) }}">
                <span>Ver as peças</span>
                <x-icon name="arrow-right"/>
            </a>
            <a class="btn btn-secondary bg-white" href="#origem">A nossa história</a>
        </div>
    </div>
</section>

@if ($pieces->isNotEmpty())
<section class="store-band" id="pecas" aria-labelledby="h-pecas">
    <div class="container d-flex align-items-end justify-content-between gap-3 mb-3 mb-lg-4">
        <header>
            <p class="eyebrow eyebrow-accent">As peças</p>
            <h2 class="store-heading" id="h-pecas">O que sai do atelier</h2>
        </header>
        <div class="d-flex align-items-center gap-3">
            <a class="btn btn-link px-0 d-none d-lg-inline-flex text-nowrap" href="{{ route('store.products', absolute: false) }}">
                Ver o catálogo <x-icon name="arrow-right"/>
            </a>
            <button class="btn btn-icon piece-row-pause" type="button" aria-label="Pausar a fila de peças" aria-pressed="false" hidden>
                <x-icon name="pause" class="when-playing"/><x-icon name="play" class="when-paused"/>
            </button>
        </div>
    </div>

    <div class="piece-row" role="region" aria-label="Peças" tabindex="0" data-piece-row>
        <ul class="piece-row-list list-unstyled">
            @foreach ($pieces as $piece)
            @include('store.components.piece-card', ['piece' => $piece])
            @endforeach
        </ul>
    </div>
</section>
@endif

<section class="container store-band" id="origem" aria-labelledby="h-origem">
    <div class="origin-card">
        <img class="origin-photo fade-in" src="/static/img/hero.webp" width="1200" height="900"
             alt="Os dois artesãos da Coisas com Gosto na banca da feira" loading="lazy">
        <div class="origin-text">
            <p class="eyebrow eyebrow-accent">Origem</p>
            <h2 class="store-heading mb-3" id="h-origem">O que é tão nosso</h2>
            <p class="prose">
                Tudo começou pelo amor que sempre tivemos por aquilo que é tão
                nosso, genuíno, autêntico: as nossas raízes Vianenses.
            </p>
            <p class="prose">
                Sustentados por essa paixão fomos buscar à filigrana e aos
                bordados a inspiração para peças únicas e originais que conjugam
                o tradicional com um toque de modernidade.
            </p>
            <p class="prose">
                Fomos resgatar os “riscos” das toalhas, das barras das saias, das
                camisas que estavam religiosamente guardados pela matriarca da
                família que fez do lavor grande parte da sua vida, e aplicamos a
                peças que marcam a diferença e que levam o nome de Viana mais longe.
            </p>
            <p class="prose mb-0">
                Cada artigo é meticulosamente pensado e trabalhado à mão. E é isso
                que nos faz continuar, o amor que depositamos em cada artigo…
            </p>
        </div>
    </div>
</section>

<section class="container store-band" id="oficio" aria-labelledby="h-oficio">
    <p class="eyebrow eyebrow-accent">O ofício</p>
    <h2 class="store-heading measure-wide mb-4" id="h-oficio">Cada peça passa por três mãos-cheias de tempo</h2>

    <ol class="row row-cols-1 row-cols-md-3 g-2 g-lg-3 list-unstyled mb-0">
        @foreach ([
            ['pencil-ruler', 'Desenhar', 'Começa tudo no desenho. Pensamos a peça a partir do que ela vai servir, e é o uso que decide a forma que vai ter.'],
            ['brush', 'Pintar', 'As cores são dadas à mão, camada sobre camada, seguindo os padrões que herdámos dos trajes da região.'],
            ['hammer', 'Acabar', 'Lixar, selar e montar. É aqui que se decide se leva fio para pendurar ou se fica de pé, à espera de companhia.'],
        ] as [$icon, $title, $text])
        <li class="col">
            <div class="card craft-step h-100">
                <span class="disc disc-calm craft-step-disc"><x-icon :name="$icon"/></span>
                <div>
                    <p class="eyebrow mb-1">Passo {{ $loop->iteration }}</p>
                    <h3 class="mb-2">{{ $title }}</h3>
                    <p class="mb-0">{{ $text }}</p>
                </div>
            </div>
        </li>
        @endforeach
    </ol>
</section>

@include('store.components.how-we-work')

@if ($featured || $series->isNotEmpty())
@include('store.components.events')
@endif

@include('store.components.faq')

@endsection

@section('page_scripts')
<script type="module" src="/static/js/store/showcase.js"></script>
<script type="module" src="/static/js/store/piece-row.js"></script>
<script type="module" src="/static/js/store/reveal.js"></script>
@endsection
