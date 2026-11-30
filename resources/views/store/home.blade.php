@extends('layouts.store')

@section('page_title', 'Início')

@section('content')
<header class="container hero">
    <div class="hero-text">
        <p class="eyebrow eyebrow-accent">Viana do Castelo · feito à mão</p>
        <h1 class="store-display">Peças que guardam<br class="d-none d-lg-inline"> a nossa terra.</h1>
        <p class="lead-text measure-narrow mb-0">
            Madeira e tecido trabalhados um a um, com os motivos que
            atravessam gerações no Alto Minho.
        </p>
    </div>

    <figure class="hero-figure mb-0">
        <img class="hero-photo" src="/static/img/hero-lid.jpg" width="1200" height="960"
             alt="Caixa redonda em madeira branca, a tampa pintada com a filigrana de Viana a dourado">
        <figcaption class="photo-pill-wrap">
            @php($pill = '<span class="swatch-set"><span class="swatch" style="background:#f5f3ef"></span><span class="swatch" style="background:#C9A227"></span></span><span class="text-truncate">Caixa Redonda Filigrana<span class="d-none d-lg-inline"> · Branco e Dourado</span></span>')
            @if ($heroPieceId)
            <a class="photo-pill" href="{{ route('store.product', $heroPieceId, false) }}">{!! $pill !!}</a>
            @else
            <span class="photo-pill">{!! $pill !!}</span>
            @endif
        </figcaption>
    </figure>

    <div class="hero-actions">
        <a class="btn btn-primary" href="{{ route('store.products', absolute: false) }}">
            <span>Ver as peças</span>
            <x-icon name="arrow-right"/>
        </a>
        <a class="btn btn-secondary bg-white" href="#origem">A nossa história</a>
    </div>
</header>

@if ($productTypes->isNotEmpty())
<section class="container store-band" id="pecas" aria-labelledby="h-pecas">
    <div class="d-flex align-items-end justify-content-between gap-4 mb-4">
        <header>
            <p class="eyebrow eyebrow-accent">As peças</p>
            <h2 class="store-heading" id="h-pecas">O que sai da oficina</h2>
            <p class="lead-text-sm mb-0">Escolha uma família de peças para ver tudo o que temos dela.</p>
        </header>
        <a class="btn btn-link px-0 d-none d-lg-inline-flex text-nowrap" href="{{ route('store.products', absolute: false) }}">
            Ver o catálogo <x-icon name="arrow-right"/>
        </a>
    </div>

    <ul class="row row-cols-2 row-cols-lg-4 g-2 g-lg-3 list-unstyled mb-0">
        @foreach ($productTypes as $type)
        @php($cover = $type->getRelation('cover'))
        <li class="col">
            <a class="photo-card h-100" href="{{ route('store.products', ['type_id' => $type->id, 'all' => 1], false) }}">
                <span class="photo-card-media">
                    @if ($cover)
                    <img src="{{ $cover['url'] }}" alt="" width="720" height="900" loading="lazy">
                    @else
                    <span class="photo-card-empty">fotografia a caminho</span>
                    @endif
                </span>
                <span class="photo-card-name">{{ $type->name }}</span>
                <span class="photo-card-sub">{{ $type->pieces }} {{ $type->pieces === 1 ? 'peça' : 'peças' }}</span>
            </a>
        </li>
        @endforeach

        <li class="col">
            <a class="photo-card photo-card-all h-100" href="{{ route('store.products', absolute: false) }}">
                @if ($mosaic->count() === 4)
                <span class="photo-mosaic d-none d-lg-grid">
                    @foreach ($mosaic as $url)
                    <img src="{{ $url }}" alt="" width="240" height="240" loading="lazy">
                    @endforeach
                </span>
                @endif
                <span class="d-flex flex-column-reverse flex-lg-row align-items-start align-items-lg-center justify-content-between gap-2 mt-auto">
                    <span class="photo-card-name">Ver tudo</span>
                    <span class="disc disc-arrow"><x-icon name="arrow-right"/></span>
                </span>
                <span class="photo-card-sub">O catálogo, {{ $pieces }} {{ $pieces === 1 ? 'peça' : 'peças' }}</span>
            </a>
        </li>
    </ul>
</section>
@endif

<section class="container store-band" id="origem" aria-labelledby="h-origem">
    <div class="origin-card">
        <img class="origin-photo" src="/static/img/hero.webp" width="1200" height="900"
             alt="Os dois artesãos da Coisas com Gosto na banca da feira" loading="lazy">
        <div class="origin-text">
            <p class="eyebrow eyebrow-accent">Origem</p>
            <h2 class="store-heading mb-3" id="h-origem">Começou numa bancada pequena</h2>
            <p class="prose">
                A Coisas com Gosto nasceu do gosto por trabalhar madeira em
                casa, ao fim do dia, em Viana do Castelo. Primeiro foram
                lembranças para a família. Depois pediram-nos uma, e outra,
                e a bancada deixou de chegar.
            </p>
            <p class="prose mb-0">
                Continuamos a fazer tudo aqui, à mão, no mesmo sítio. Nada
                sai da oficina sem passar por nós.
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

@if ($events->isNotEmpty())
@include('store.components.timeline')
@endif

@endsection
