@extends('layouts.store')

@section('page_title', $product->name ?? 'Peça')
@if ($product?->description)
@section('description', $product->description)
@endif
@if ($photo)
@section('image', url($photo->url))
@endif

@section('content')
<section class="section">
    <div class="container">

        <nav class="mb-4" aria-label="Onde está">
            <ol class="breadcrumb fs-7 mb-0">
                <li class="breadcrumb-item"><a href="{{ route('store.products', absolute: false) }}">Peças</a></li>
                <li class="breadcrumb-item active" aria-current="page" id="crumb-name">…</li>
            </ol>
        </nav>

        <div id="product-detail" class="row g-5" data-product-id="{{ $productId }}">

            <div class="col-lg-7">
                <div class="gallery">
                    <figure class="gallery-stage mb-0" id="gallery-stage">
                        <span class="placeholder-glow" data-skeleton aria-hidden="true"><span class="placeholder position-absolute top-0 start-0 w-100 h-100"></span></span>
                        <img id="stage-image" src="" alt="" width="720" height="720" hidden>

                        <button class="disc stage-arrow stage-arrow-left" data-prev type="button" aria-label="Imagem anterior">
                            <x-icon name="chevron-left"/>
                        </button>
                        <button class="disc stage-arrow stage-arrow-right" data-next type="button" aria-label="Imagem seguinte">
                            <x-icon name="chevron-right"/>
                        </button>

                        <span class="stage-zoom" id="stage-zoom" hidden>
                            <x-icon name="zoom-in"/>
                            <span>Ampliar</span>
                        </span>

                        <span class="stage-counter" id="stage-counter"></span>
                    </figure>

                    <div class="thumb-strip" id="thumb-strip"></div>
                </div>

                <p id="gallery-empty" class="alert alert-light text-center mt-3" hidden>
                Esta peça ainda não tem imagens.
                </p>
            </div>

            <div class="col-lg-5">
                <h1 class="h2 mb-3 placeholder-glow" id="product-name"><span class="placeholder col-8"></span></h1>

                <div class="mb-4" id="variants-block" hidden>
                    <p class="eyebrow mb-2">Cores</p>
                    <div class="d-flex flex-wrap align-items-center gap-2" id="variant-options"></div>
                    <p class="fs-7 text-body-secondary mt-2 mb-0">
                    Escolhida: <span class="fw-semibold text-body" id="variant-chosen"></span>
                    </p>
                </div>

                <div class="mb-4" id="sizes-block" hidden>
                    <p class="eyebrow mb-2">Tamanhos</p>
                    <div id="size-options"></div>
                </div>

                <p class="text-body-secondary border-top py-3 mb-0" id="product-description" hidden></p>

                {{-- Below lg only: the material and the type in one line beside the photograph. --}}
                <p class="fs-7 text-body-secondary d-lg-none mb-0" id="product-line"></p>

                <dl class="spec-list" id="product-meta"></dl>

                @if ($contact->whatsappUrl())
                <div class="mt-4" id="enquiry-block">
                    <a class="btn btn-primary btn-lg w-100" id="enquiry-link"
                                                          href="{{ $contact->whatsappUrl() }}" target="_blank" rel="noopener">
                        <x-icon name="message-circle"/>
                        <span>Pedir informações</span>
                    </a>
                    <p class="fs-7 text-body-secondary mt-3 mb-0">
                    Cada peça é feita e pintada à mão, por isso não há duas
                    exactamente iguais. Fale connosco para encomendas ou
                    personalizações.
                    </p>
                </div>
                @endif
            </div>
        </div>

        <div id="detail-error" class="alert alert-danger" hidden>
            Peça não encontrada.
        </div>

    </div>
</section>
@endsection

@section('page_scripts')
<link rel="stylesheet" href="/static/photoswipe/photoswipe.css">
<script type="module" src="/static/js/store/product.js"></script>
@endsection
