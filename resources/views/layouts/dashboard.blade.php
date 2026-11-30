@extends('layouts.base')

@section('title', $__env->yieldContent('page_title', 'Painel').' · Painel')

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
<script src="/static/sweetalert2/sweetalert2.all.min.js"></script>
@yield('page_scripts')
@endsection
