@extends('layouts.store')

@section('page_title', 'Erro do servidor')

@section('content')
<section class="section error-page">
    <div class="container">
        <div class="card error-card">
            <span class="disc error-mark"><img src="/static/img/logo.png" alt="" width="72" height="72" class="store-logo"></span>
            <p class="eyebrow eyebrow-accent">Erro 500</p>
            <h1 class="store-heading mb-3">Algo falhou do nosso lado.</h1>
            <p class="lead-text-sm mx-auto mb-4">
                Não foi nada que tenha feito. Tente outra vez daqui a um minuto; se continuar, estamos no WhatsApp.
            </p>

            <div class="error-actions">
                <a class="btn btn-primary" href="{{ url()->full() }}">Tentar outra vez</a>
                <a class="btn btn-secondary" href="#contacts">Falar connosco</a>
            </div>
        </div>
    </div>
</section>
@endsection
