@extends('layouts.store')

@section('page_title', $product->name ?? 'Peça')
@if ($product?->description)
@section('description', $product->description)
@endif
@isset($photo)
@section('image', url($photo->url))
@endisset

{{-- No offer: the price is asked for, and a made-up one would be worse than none. --}}
@if ($product)
@section('head')
@php
    $schema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Product',
        'name' => $product->name,
        'description' => $product->description ?: null,
        'url' => url()->current(),
        'image' => $product->variants->flatMap->images->take(5)->map(fn ($image) => url($image->url))->values()->all() ?: null,
        'brand' => ['@type' => 'Brand', 'name' => 'Coisas com Gosto'],
        'category' => $product->type->name,
        'material' => $product->materials->pluck('name')->implode(', ') ?: null,
    ]);
@endphp
@php
    // Shown in the result instead of /products/{id}.
    $trail = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Peças', 'item' => route('store.products')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $product->name, 'item' => url()->current()],
    ]];
@endphp
<script type="application/ld+json">@json($schema)</script>
<script type="application/ld+json">@json($trail)</script>
@endsection
@endif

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
        @endphp
        <div id="product-detail" class="product-layout">

            <section class="gallery carousel slide" id="gallery" aria-label="Fotografias">
                <figure class="gallery-stage mb-0" id="gallery-stage" tabindex="{{ $images->isEmpty() ? -1 : 0 }}"
                        aria-label="Fotografias da peça: as setas mudam de fotografia, Enter amplia">
                    <div class="carousel-inner stage-track" id="stage-track" @if ($images->isEmpty()) hidden @endif>
                        @foreach ($images as $image)
                        @include('store.components.gallery-slide', ['image' => $image, 'position' => $loop->index])
                        @endforeach
                    </div>
                    <template id="stage-slide">@include('store.components.gallery-slide', ['image' => null, 'position' => 1])</template>

                    <button class="btn btn-secondary btn-icon stage-arrow stage-arrow-left" type="button"
                            data-bs-target="#gallery" data-bs-slide="prev"
                            aria-label="Fotografia anterior" @disabled($images->count() < 2)>
                        <x-icon name="chevron-left"/>
                    </button>
                    <button class="btn btn-secondary btn-icon stage-arrow stage-arrow-right" type="button"
                            data-bs-target="#gallery" data-bs-slide="next"
                            aria-label="Fotografia seguinte" @disabled($images->count() < 2)>
                        <x-icon name="chevron-right"/>
                    </button>

                    <span class="stage-zoom" id="stage-zoom" @if ($images->isEmpty()) hidden @endif>
                        <x-icon name="zoom-in"/>
                        <span class="stage-zoom-label">Ampliar</span>
                    </span>

                    <span class="stage-counter tabular" id="stage-counter" @if ($images->count() < 2) hidden @endif>1 / {{ $images->count() }}</span>
                </figure>

                {{-- The carousel's indicators: dots on a phone, the photographs from md. --}}
                <div class="carousel-indicators thumb-strip" id="thumb-strip" @if ($images->count() < 2) hidden @endif>
                    @foreach ($images as $image)
                    @include('store.components.gallery-thumb', ['image' => $image, 'position' => $loop->index])
                    @endforeach
                </div>
                <template id="strip-thumb">@include('store.components.gallery-thumb', ['image' => null, 'position' => 1])</template>
            </section>

            <section class="product-info" aria-labelledby="product-name">
                @if ($product->isNew())<span class="badge-new mb-2">Novo</span>@endif
                <h1 class="store-heading" id="product-name">{{ $product->name }}</h1>
                <p class="product-meta">
                    <span>{{ $product->type->name }}</span>
                    @if ($product->materials->isNotEmpty())
                    <span aria-hidden="true">·</span>
                    <span>@foreach ($product->materials as $material){{ $loop->first ? $material->name : mb_strtolower($material->name) }}{{ $loop->remaining > 1 ? ', ' : ($loop->remaining === 1 ? ' e ' : '') }}@endforeach</span>
                    @endif
                    @if ($product->defaultSize)
                    <span aria-hidden="true">·</span>
                    <span>Tamanho base {{ $product->defaultSize->name }}</span>
                    @endif
                </p>
                <p class="product-summary">Preço sob consulta</p>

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
                    <fieldset>
                        <legend class="form-label">Tamanho</legend>
                        <div class="segmented" id="size-options">
                            @foreach ($product->sizes as $size)
                            <label class="segment">
                                <input class="visually-hidden" type="radio" name="size" value="{{ $loop->index }}">
                                {{ $size->name }}
                            </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @endif
                </div>

                @if ($contact->whatsappUrl())
                <div class="product-enquiry">
                    <a class="btn btn-primary btn-lg w-100" id="enquiry-link"
                       href="{{ $contact->whatsappUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="message-circle"/>
                        <span>Perguntar por esta peça</span>
                    </a>
                    {{-- The script rewrites it as the choices change; drawn here so its two lines don't arrive late. --}}
                    <p class="product-enquiry-note" id="enquiry-note"><span class="d-none d-md-inline">Abre o WhatsApp com {{ $chosen ? 'a peça e a cor já escritas' : 'a peça já escrita' }}. Sem compromisso: perguntar não é encomendar.</span>&nbsp;</p>
                </div>
                @elseif ($contact->email)
                <div class="product-enquiry">
                    <a class="btn btn-primary btn-lg w-100"
                       href="mailto:{{ $contact->email }}?subject={{ rawurlencode($product->name) }}">
                        <x-icon name="mail"/>
                        <span>Escrever-nos por e-mail</span>
                    </a>
                    <p class="product-enquiry-note">Sem compromisso: perguntar não é encomendar.</p>
                </div>
                @endif

                @if ($product->description)
                <div class="product-details" id="product-details">
                    <p class="prose mb-0" id="product-description">{{ $product->description }}</p>
                </div>
                @endif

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

        @if ($alongside->isNotEmpty())
        {{-- One pill per collection when the piece is in several; each shows that collection's other pieces. --}}
        <section class="alongside" aria-labelledby="h-alongside">
            <header class="mb-3">
                <p class="eyebrow eyebrow-accent">{{ $alongside->count() === 1 ? 'Coleção '.$alongside[0]['collection']['name'] : 'Coleções da peça' }}</p>
                <h2 class="store-heading" id="h-alongside">Mais da mesma coleção</h2>
            </header>
            @if ($alongside->count() > 1)
            <ul class="nav nav-pills alongside-pills mb-3" role="tablist" aria-label="Coleções">
                @foreach ($alongside as $row)
                <li class="nav-item" role="presentation">
                    <button type="button" @class(['nav-link', 'active' => $loop->first]) data-bs-toggle="pill" role="tab"
                            data-bs-target="#alongside-{{ $row['collection']['id'] }}" aria-controls="alongside-{{ $row['collection']['id'] }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $row['collection']['name'] }}</button>
                </li>
                @endforeach
            </ul>
            @endif
            <div class="tab-content">
                @foreach ($alongside as $row)
                <div @class(['tab-pane', 'active' => $loop->first]) id="alongside-{{ $row['collection']['id'] }}" @if ($alongside->count() > 1) role="tabpanel" @endif>
                    <div class="piece-row" role="region" aria-label="Mais da coleção {{ $row['collection']['name'] }}" tabindex="0">
                        <ul class="piece-row-list list-unstyled">
                            @foreach ($row['pieces'] as $piece)
                            @include('store.components.piece-card', ['piece' => $piece])
                            @endforeach
                        </ul>
                    </div>
                    <a class="btn btn-link px-0 mt-2" href="/products?collection_id={{ $row['collection']['id'] }}">
                        Ver a coleção {{ $row['collection']['name'] }} <x-icon name="arrow-right"/>
                    </a>
                </div>
                @endforeach
            </div>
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
