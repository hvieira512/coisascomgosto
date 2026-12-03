@extends('layouts.store')

@section('page_title', $product->name ?? 'Peça')
@if ($product?->description)
@section('description', $product->description)
@endif
@isset($photo)
@section('image', url($photo->url))
@endisset

@php
    $count = fn (int $n, string $one, string $many) => $n.' '.($n === 1 ? $one : $many);
@endphp

@section('content')
<section class="section product-page">
    <div class="container">

        <nav class="product-crumb" aria-label="Onde está">
            <a class="back-pill" href="{{ route('store.products', absolute: false) }}">
                <x-icon name="chevron-left" class="icon-sm"/>Peças
            </a>
            @if ($product)
            <span class="d-none d-md-inline" aria-current="page">{{ $product->name }}</span>
            <button class="copy-link" type="button" id="copy-link">
                <x-icon name="link-2" class="icon-sm"/><span class="copy-link-label">Copiar ligação</span>
            </button>
            <span class="visually-hidden" aria-live="polite" id="copy-link-status"></span>
            @endif
        </nav>

        @if ($product)
        @php
            $images = $chosen?->images ?? collect();
            $collections = $data['collections'];
            // [icon, label, [[catalogue link or null, name], ...]]
            $facts = array_filter([
                [$data['type']['icon'], 'Tipo', [["/products?type_id={$product->type->id}", $product->type->name]]],
                $product->materials->isNotEmpty() ? [
                    'layers',
                    $product->materials->count() === 1 ? 'Material' : 'Materiais',
                    $product->materials->map(fn ($material) => ["/products?material_id={$material->id}", $material->name])->all(),
                ] : null,
                $collections ? [
                    'bookmark',
                    count($collections) === 1 ? 'Coleção' : 'Coleções',
                    array_map(fn ($collection) => ["/products?collection_id={$collection['id']}", $collection['name']], $collections),
                ] : null,
                $product->defaultSize ? ['ruler', 'Tamanho base', [[null, $product->defaultSize->name]]] : null,
            ]);
        @endphp
        <div id="product-detail" class="product-layout">

            <section class="gallery" aria-label="Fotografias">
                {{-- gallery.js renderSlides() redraws the track on a change of colour; keep the two alike. --}}
                <figure class="gallery-stage mb-0" id="gallery-stage" tabindex="{{ $images->isEmpty() ? -1 : 0 }}"
                        aria-label="Fotografias da peça: as setas mudam de fotografia, Enter amplia">
                    <ul class="stage-track" id="stage-track" tabindex="-1" @if ($images->isEmpty()) hidden @endif>
                        @foreach ($images as $image)
                        <li class="stage-slide">
                            <img @class(['fade-in' => $loop->first]) src="{{ $image->url }}" alt="{{ $image->alt }}"
                                 @unless ($loop->first) loading="lazy" @endunless>
                        </li>
                        @endforeach
                    </ul>

                    <button class="btn btn-secondary btn-icon stage-arrow stage-arrow-left" data-prev type="button"
                            aria-label="Fotografia anterior" @disabled($images->count() < 2)>
                        <x-icon name="chevron-left"/>
                    </button>
                    <button class="btn btn-secondary btn-icon stage-arrow stage-arrow-right" data-next type="button"
                            aria-label="Fotografia seguinte" @disabled($images->count() < 2)>
                        <x-icon name="chevron-right"/>
                    </button>

                    <span class="stage-zoom" id="stage-zoom" @if ($images->isEmpty()) hidden @endif>
                        <x-icon name="zoom-in"/>
                        <span class="stage-zoom-label">Ampliar</span>
                    </span>

                    <span class="stage-counter tabular" id="stage-counter" @if ($images->count() < 2) hidden @endif>1 / {{ $images->count() }}</span>
                </figure>

                <div class="stage-dots" id="stage-dots" aria-hidden="true" @if ($images->count() < 2) hidden @endif>
                    @foreach ($images as $image)
                    <span @class(['is-active' => $loop->first])></span>
                    @endforeach
                </div>

                {{-- gallery.js renderStrip() redraws this strip on a change of colour; keep the two alike. --}}
                <div class="thumb-strip" id="thumb-strip" @if ($images->count() < 2) hidden @endif>
                    @if ($images->count() > 1)
                    <div class="strip-group">
                        <ul class="strip-track">
                            @foreach ($images as $image)
                            <li>
                                <button class="strip-thumb @if ($loop->first) is-active @endif" type="button" data-index="{{ $loop->index }}"
                                        aria-label="Ver imagem {{ $loop->iteration }}">
                                    <img src="{{ $image->url }}" alt="{{ $image->alt }}" loading="lazy">
                                </button>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif
                </div>
            </section>

            <section class="product-info" aria-labelledby="product-name">
                @if ($product->isNew())<span class="badge-new mb-2">Novo</span>@endif
                <h1 class="store-heading" id="product-name">{{ $product->name }}</h1>
                <p class="product-summary" id="product-summary">{{ implode(' · ', array_filter([
                    $product->sizes->isNotEmpty() ? $count($product->sizes->count(), 'tamanho', 'tamanhos') : null,
                    $product->variants->isNotEmpty() ? $count($product->variants->count(), 'conjunto de cores', 'conjuntos de cores') : null,
                    'Preço sob consulta',
                ])) }}</p>

                <div class="product-choices">
                    @if ($chosen)
                    <fieldset id="variants-block">
                        <legend class="form-label">Cores <span class="text-body" id="variant-chosen">· {{ $chosen->colorSet->name }}</span></legend>
                        <div class="d-flex flex-wrap gap-2" id="variant-options">
                            @foreach ($product->variants as $variant)
                            <label class="variant-option" title="{{ $variant->colorSet->name }}">
                                <input class="visually-hidden" type="radio" name="color-set" value="{{ $loop->index }}" @checked($variant->is($chosen))>
                                @include('store.components.swatches', ['colorSet' => $variant->colorSet])
                                <span>{{ $variant->colorSet->name }}</span>
                                <x-icon name="check" class="variant-check"/>
                            </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @endif

                    @if ($product->sizes->isNotEmpty())
                    <fieldset id="sizes-block">
                        <legend class="form-label">Tamanho</legend>
                        <div class="segmented" id="size-options">
                            @foreach ($product->sizes as $size)
                            <label class="segment">
                                <input class="visually-hidden" type="radio" name="size" value="{{ $loop->index }}" data-size="{{ $size->name }}">
                                {{ $size->name }}
                            </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @endif
                </div>

                @if ($contact->whatsappUrl())
                <div class="product-enquiry" id="enquiry-block">
                    <a class="btn btn-primary btn-lg w-100" id="enquiry-link"
                       href="{{ $contact->whatsappUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="message-circle"/>
                        <span>Perguntar por esta peça</span>
                    </a>
                    {{-- The script rewrites it as the choices change; drawn here so its two lines don't arrive late. --}}
                    <p class="product-enquiry-note" id="enquiry-note"><span class="d-none d-md-inline">Abre o WhatsApp com {{ $chosen ? 'a peça e a cor já escritas' : 'a peça já escrita' }}. Sem compromisso: perguntar não é encomendar.</span>&nbsp;</p>
                </div>
                @elseif ($contact->email)
                <div class="product-enquiry" id="enquiry-block">
                    <a class="btn btn-primary btn-lg w-100" id="enquiry-mail"
                       href="mailto:{{ $contact->email }}?subject={{ rawurlencode($product->name) }}">
                        <x-icon name="mail"/>
                        <span>Escrever-nos por e-mail</span>
                    </a>
                    <p class="product-enquiry-note">Sem compromisso: perguntar não é encomendar.</p>
                </div>
                @endif

                <div class="product-details" id="product-details">
                    @if ($product->description)
                    <p class="prose mb-0" id="product-description">{{ $product->description }}</p>
                    @endif

                    {{-- Each value a way into the catalogue, filtered by it. --}}
                    <section class="piece-facts" aria-labelledby="h-facts">
                        <h2 class="piece-facts-title" id="h-facts">Sobre a peça</h2>
                        <ul class="list-unstyled mb-0">
                            {{-- Keys survive array_filter: 0 and 1 are the type and the materials, which share a row. --}}
                            @foreach ($facts as $key => [$icon, $label, $values])
                            <li @class(['piece-fact', 'piece-fact--half' => $key < 2])>
                                <span class="piece-fact-icon"><x-icon :name="$icon"/></span>
                                <span class="piece-fact-body">
                                    <span class="piece-fact-label">{{ $label }}</span>
                                    <span class="piece-fact-values">
                                        @foreach ($values as [$href, $name])
                                        @if ($href)
                                        <a class="piece-fact-value" href="{{ $href }}">{{ $name }}</a>
                                        @else
                                        <span class="piece-fact-value">{{ $name }}</span>
                                        @endif
                                        @endforeach
                                    </span>
                                </span>
                            </li>
                            @endforeach
                        </ul>
                    </section>
                </div>

                <div class="product-handmade">
                    <x-icon name="brush" class="d-none d-md-block"/>
                    <p class="mb-0">
                        Cada peça é feita e pintada à mão, por isso nenhuma sai
                        igual a outra. Quer outra cor, um nome ou outro tamanho?
                        Pergunte-nos: muitas vezes é possível.
                    </p>
                </div>
            </section>
        </div>

        @if ($alongside)
        <section class="alongside" aria-labelledby="h-alongside">
            <div class="d-flex align-items-end justify-content-between gap-3 mb-3">
                <header>
                    <p class="eyebrow eyebrow-accent">Coleção {{ $alongside['collection']['name'] }}</p>
                    <h2 class="store-heading" id="h-alongside">Mais da mesma coleção</h2>
                </header>
                <a class="btn btn-link px-0 d-none d-md-inline-flex text-nowrap" href="/products?collection_id={{ $alongside['collection']['id'] }}">
                    Ver a coleção <x-icon name="arrow-right"/>
                </a>
            </div>
            <div class="piece-row" role="region" aria-label="Mais da mesma coleção" tabindex="0">
                <ul class="piece-row-list list-unstyled">
                    @foreach ($alongside['pieces'] as $piece)
                    @include('store.components.piece-card', ['piece' => $piece])
                    @endforeach
                </ul>
            </div>
            <a class="btn btn-link px-0 d-md-none" href="/products?collection_id={{ $alongside['collection']['id'] }}">
                Ver a coleção <x-icon name="arrow-right"/>
            </a>
        </section>
        @endif
        @else
        <div id="detail-error" class="card empty-state">
            <span class="disc disc-lg disc-calm"><x-icon name="search-x"/></span>
            <h1 class="h3">Esta peça já não está no catálogo.</h1>
            <p>Se a viu numa feira, pergunte-nos por ela; as outras continuam todas aqui.</p>
            <a class="btn btn-primary align-self-start" href="{{ route('store.products', absolute: false) }}">Ver as peças</a>
        </div>
        @endif

    </div>
</section>
@endsection

@if ($product)
@section('page_scripts')
<script type="application/json" id="product-data">@json($data)</script>
<link rel="stylesheet" href="/static/photoswipe/photoswipe.css">
<script type="module" src="/static/js/store/product.js"></script>
@endsection
@endif
