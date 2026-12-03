@extends('layouts.base')

{{-- page_title arrives escaped; HtmlString stops the section escaping it again. --}}
@section('title', new \Illuminate\Support\HtmlString($__env->yieldContent('page_title', 'Painel').' · Painel'))

@section('body_class', 'dashboard-body')

@section('styles')
<link rel="stylesheet" href="/static/css/dashboard.css">
@endsection

@section('body')
@php
    // Label, route, icon, rail group, and the tab bar's label (null: in its "Mais" sheet).
    $nav = [
        ['Início', 'dashboard.home', 'house', '', 'Início'],
        ['Peças', 'dashboard.products', 'package', 'Catálogo', 'Peças'],
        ['Tipos e materiais', 'dashboard.types', 'shapes', 'Catálogo', null],
        ['Cores e conjuntos', 'dashboard.colors', 'palette', 'Catálogo', 'Cores'],
        ['Coleções', 'dashboard.collections', 'layers', 'Catálogo', 'Coleções'],
        ['Eventos', 'dashboard.events', 'calendar', 'Oficina', null],
        ['Contactos', 'dashboard.contacts', 'contact-round', 'Oficina', null],
    ];
@endphp
@include('dashboard.components.sidebar')

<main id="main" class="dash-work">
    @yield('content')
</main>

@include('dashboard.components.tabbar')
@endsection

@section('scripts')
{{-- Another dashboard page is built while the pointer rests on its link, so the
     switch is instant. Links only: Sair is a POST form and the shop is outside
     /dashboard (opening it would count as a visit). core/api.js holds the
     page's data requests until it is actually shown, so the data is fresh. --}}
<script type="speculationrules">
{"prerender": [{"where": {"and": [{"href_matches": "/dashboard/*"}, {"not": {"selector_matches": "[aria-current=page]"}}]}, "eagerness": "moderate"}]}
</script>
@yield('page_scripts')
@endsection
