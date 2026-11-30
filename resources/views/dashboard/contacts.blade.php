@extends('layouts.dashboard')

@section('page_title', 'Contactos')

@section('content')
@include('dashboard.components.page-head', ['eyebrow' => 'Oficina', 'title' => 'Contactos',
    'subtitle' => 'O que aparece no rodapé de todas as páginas da loja.'])

<div class="row g-4">
    <div class="col-xl-8">
        <form class="card" id="contact-form">
            <div class="card-body">
                <h2 class="h3 mb-3">Morada e e-mail</h2>

                <div class="mb-3">
                    <label class="form-label" for="cf-address">Morada</label>
                    <input class="form-control" id="cf-address" name="address"
                           placeholder="Rua de Cardielos, n. 222, Viana do Castelo">
                </div>

                <div class="mb-3">
                    <label class="form-label" for="cf-maps_url">Ligação do mapa</label>
                    <input class="form-control" id="cf-maps_url" name="maps_url"
                           placeholder="https://maps.app.goo.gl/...">
                    <p class="help mb-0">Abre a morada em «Ver no mapa». Prefira a ligação curta do Google Maps.</p>
                </div>

                <div class="mb-4">
                    <label class="form-label" for="cf-email">E-mail</label>
                    <input class="form-control" id="cf-email" name="email" type="email"
                           placeholder="geral@coisascomgosto.pt">
                </div>

                <h2 class="h3 border-top pt-4 mb-3">Redes</h2>

                <div class="mb-3">
                    <label class="form-label" for="cf-whatsapp">WhatsApp</label>
                    <input class="form-control" id="cf-whatsapp" name="whatsapp" inputmode="numeric"
                           placeholder="939320334">
                    <p class="help mb-0" id="cf-whatsapp-preview"></p>
                </div>

                <div class="mb-3">
                    <label class="form-label" for="cf-instagram_url">Instagram</label>
                    <input class="form-control" id="cf-instagram_url" name="instagram_url"
                           placeholder="https://www.instagram.com/...">
                </div>

                <div class="mb-4">
                    <label class="form-label" for="cf-facebook_url">Facebook</label>
                    <input class="form-control" id="cf-facebook_url" name="facebook_url"
                           placeholder="https://www.facebook.com/...">
                </div>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button class="btn btn-primary" id="contact-save" type="submit">Guardar alterações</button>
                    <button class="btn btn-secondary" id="contact-reset" type="button" disabled>Desfazer alterações</button>
                    <span class="fs-7 text-body-secondary ms-sm-auto" id="contact-state" role="status">Sem alterações por guardar</span>
                </div>
            </div>
        </form>
    </div>

    <div class="col-xl-4">
        <h2 class="h3 mb-1">Como aparece na loja</h2>
        <p class="fs-7 text-body-secondary">Muda enquanto escreve. Um campo vazio não aparece.</p>
        <div class="card"><div class="card-body" id="contact-preview"></div></div>
    </div>
</div>
@endsection

@section('page_scripts')
<script type="module" src="/static/js/dashboard/contacts.js"></script>
@endsection
