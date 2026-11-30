@extends('layouts.store')

@section('page_title', $product->name ?? 'Peça')
@if ($product?->description)
@section('description', $product->description)
@endif
@if ($photo)
@section('image', url($photo->url))
@endif

@section('content')
<section class="section product-page">
    <div class="container">

        <nav class="product-crumb" aria-label="Onde está">
            <a class="back-pill" href="{{ route('store.products', absolute: false) }}">
                <x-icon name="chevron-left" class="icon-sm"/>Peças
            </a>
            <span class="d-none d-lg-inline" aria-current="page" id="crumb-name">…</span>
        </nav>

        <div id="product-detail" class="product-layout" data-product-id="{{ $productId }}">

            <section class="gallery" aria-label="Fotografias">
                <figure class="gallery-stage mb-0" id="gallery-stage">
                    <span class="placeholder-glow" data-skeleton aria-hidden="true"><span class="placeholder position-absolute top-0 start-0 w-100 h-100"></span></span>
                    <img id="stage-image" src="" alt="" width="720" height="720" hidden>

                    <button class="btn btn-secondary btn-icon stage-arrow stage-arrow-left" data-prev type="button" aria-label="Fotografia anterior">
                        <x-icon name="chevron-left"/>
                    </button>
                    <button class="btn btn-secondary btn-icon stage-arrow stage-arrow-right" data-next type="button" aria-label="Fotografia seguinte">
                        <x-icon name="chevron-right"/>
                    </button>

                    <span class="stage-zoom" id="stage-zoom" hidden>
                        <x-icon name="zoom-in"/>
                        <span class="stage-zoom-label">Ampliar</span>
                    </span>

                    <span class="stage-counter tabular" id="stage-counter"></span>
                </figure>

                <div class="thumb-strip" id="thumb-strip"></div>

                <p id="gallery-empty" class="text-body-secondary text-center mt-3 mb-0" hidden>
                    Esta peça ainda não tem imagens.
                </p>
            </section>

            <section class="product-info" aria-labelledby="product-name">
                <p class="eyebrow eyebrow-accent mb-1" id="product-type"></p>
                <h1 class="store-title placeholder-glow" id="product-name"><span class="placeholder col-8"></span></h1>
                <p class="product-summary" id="product-summary"></p>

                <div class="product-choices">
                    <fieldset id="variants-block" hidden>
                        <legend class="form-label">Cores <span class="text-body" id="variant-chosen"></span></legend>
                        <div class="d-flex flex-wrap gap-2" id="variant-options"></div>
                    </fieldset>

                    <fieldset id="sizes-block" hidden>
                        <legend class="form-label">Tamanho</legend>
                        <div class="segmented" id="size-options"></div>
                    </fieldset>
                </div>

                @if ($contact->whatsappUrl())
                <div class="product-enquiry" id="enquiry-block">
                    <a class="btn btn-primary btn-lg w-100" id="enquiry-link"
                       href="{{ $contact->whatsappUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="message-circle"/>
                        <span>Pedir informações</span>
                    </a>
                    <p class="product-enquiry-note" id="enquiry-note"></p>
                </div>
                @endif

                <div class="product-details" id="product-details">
                    <p class="prose mb-0" id="product-description" hidden></p>
                    <dl class="spec-list mb-0" id="product-meta"></dl>
                </div>

                <div class="product-handmade">
                    <x-icon name="brush" class="d-none d-lg-block"/>
                    <p class="mb-0">
                        Cada peça é feita e pintada à mão, por isso não há duas
                        exactamente iguais. Fale connosco para encomendas ou
                        personalizações.
                    </p>
                </div>
            </section>
        </div>

        <div id="detail-error" class="card empty-state" hidden>
            <span class="disc disc-lg disc-calm"><x-icon name="search-x"/></span>
            <h1 class="h3">Peça não encontrada.</h1>
            <p>Pode ter saído do catálogo. As outras continuam todas lá.</p>
            <a class="btn btn-primary align-self-start" href="{{ route('store.products', absolute: false) }}">Ver as peças</a>
        </div>

    </div>
</section>
@endsection

@section('page_scripts')
<link rel="stylesheet" href="/static/photoswipe/photoswipe.css">
<script type="module" src="/static/js/store/product.js"></script>
@endsection
