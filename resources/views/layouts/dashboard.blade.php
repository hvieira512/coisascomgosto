@extends('layouts.base')

{{-- page_title arrives escaped; HtmlString stops the section escaping it again. --}}
@section('title', new \Illuminate\Support\HtmlString($__env->yieldContent('page_title', 'Painel').' · Painel'))

@section('body_class', 'dashboard-body')

@section('styles')
<link rel="stylesheet" href="/static/css/dashboard.css">
@endsection

@section('body')
@include('dashboard.components.sidebar')

<main id="main" class="dash-work">
    @yield('content')
</main>

@include('dashboard.components.tabbar')
@endsection

@section('scripts')
@yield('page_scripts')
@endsection
