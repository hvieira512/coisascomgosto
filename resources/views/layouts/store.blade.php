@extends('layouts.base')

{{-- page_title arrives escaped; HtmlString stops the section escaping it again. --}}
@section('title', new \Illuminate\Support\HtmlString($__env->yieldContent('page_title').' · Coisas com Gosto'))

@section('styles')
<link rel="stylesheet" href="/static/css/store.css">
@endsection

@section('body')
@include('store.components.navbar')

<main id="main">
    @yield('content')
</main>

@include('store.components.footer')
@endsection

@section('scripts')
<script type="module" src="/static/js/store/visit.js"></script>
<script type="module" src="/static/js/store/menu.js"></script>
<script type="module" src="/static/js/core/fade-in.js"></script>
@yield('page_scripts')
@endsection
