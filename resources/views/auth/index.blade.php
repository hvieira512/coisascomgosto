@extends('layouts.base')

@section('title', 'Entrar · Coisas com Gosto')

@section('styles')
<link rel="stylesheet" href="/static/css/auth.css">
@endsection

@section('body')
<main id="main" class="auth-page">

    <section class="auth-panel">
        <a class="auth-brand" href="{{ route('store.home', absolute: false) }}">
            <img src="/static/img/logo.png" alt="" width="40" height="40" class="store-logo">
            <span>Coisas com Gosto</span>
        </a>

        <div class="auth-body">
            <div>
                <p class="eyebrow auth-eyebrow">Área reservada</p>
                <h1 class="auth-title">Entrar no painel</h1>
            </div>

            <form id="auth-form" class="card auth-form" novalidate>
                <label class="form-label" for="usernameField">Utilizador</label>
                <input type="text" class="form-control" name="username" id="usernameField"
                       autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus
                       aria-describedby="username-error">
                <p class="field-error" id="username-error" role="alert"></p>

                <label class="form-label mt-3" for="passwordField">Palavra-passe</label>
                <div class="position-relative">
                    <input type="password" class="form-control auth-password" name="password" id="passwordField"
                           autocomplete="current-password" required
                           aria-describedby="password-error">
                    <button class="btn btn-ghost btn-icon auth-reveal" type="button" id="revealPassword"
                            aria-label="Mostrar palavra-passe" aria-pressed="false">
                        <x-icon name="eye"/>
                    </button>
                </div>
                <p class="field-error" id="password-error" role="alert"></p>

                <button type="submit" id="submitBtn" class="btn btn-primary w-100 mt-4">
                    <span>Entrar</span>
                    <x-icon name="arrow-right"/>
                </button>
            </form>

            <p class="fs-7 text-body-secondary mt-3 mx-1 mb-0">
                As contas são criadas pelo atelier. Se se esqueceu da palavra-passe, peça
                uma nova a quem gere o painel.
            </p>
        </div>

        <a class="btn btn-link px-0 align-self-start" href="{{ route('store.home', absolute: false) }}">
            <x-icon name="arrow-left"/> Voltar à loja
        </a>
    </section>

    <figure class="auth-aside mb-0" aria-hidden="true">
        <img src="/static/img/hero-lid.jpg" alt="">
        <figcaption class="photo-pill">
            <span class="swatch-set"><span class="swatch" style="background:#f5f3ef"></span><span class="swatch" style="background:#C9A227"></span></span>
            Caixa Redonda Filigrana · Branco e Dourado
        </figcaption>
    </figure>

</main>
@endsection

@section('scripts')
<script type="module" src="/static/js/auth/auth.js"></script>
@endsection
