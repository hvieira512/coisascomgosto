@extends('layouts.store')

@section('page_title', 'Erro do servidor')
@section('compact_footer', true)

@section('content')
<section class="section error-page">
    <div class="container">
        <div class="card error-card">
            <span class="disc error-mark"><img src="/static/img/logo.png" alt="" width="72" height="72"></span>
            <p class="eyebrow eyebrow-accent">Erro 500</p>
            <h1 class="store-title mb-3">Algo correu mal</h1>
            <p class="lead-text-sm mx-auto mb-4">
                Ocorreu um erro inesperado do nosso lado. Tente novamente dentro de momentos.
            </p>

            <div class="error-actions">
                <a class="btn btn-primary" href="{{ route('store.home', absolute: false) }}">Voltar ao início</a>
            </div>
        </div>
    </div>
</section>
@endsection
