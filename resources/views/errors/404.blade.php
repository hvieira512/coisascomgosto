@extends('layouts.store')

@section('page_title', 'Página não encontrada')

@section('content')
<section class="section error-page">
    <div class="container">
        <div class="card error-card">
            <span class="disc error-mark"><img src="/static/img/logo.png" alt="" width="72" height="72" class="store-logo"></span>
            <p class="eyebrow eyebrow-accent">Erro 404</p>
            <h1 class="store-heading mb-3">Não encontrámos esta página.</h1>
            <p class="lead-text-sm mx-auto mb-4">
                Pode ter mudado de sítio. As peças continuam todas no catálogo.
            </p>

            <div class="error-actions">
                <a class="btn btn-primary" href="{{ route('store.products', absolute: false) }}">
                    Ver as peças <x-icon name="arrow-right"/>
                </a>
                <a class="btn btn-secondary" href="{{ route('store.home', absolute: false) }}">Voltar ao início</a>
            </div>
        </div>
    </div>
</section>
@endsection
