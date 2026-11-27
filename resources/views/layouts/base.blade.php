<!DOCTYPE html>
<html lang="pt" data-bs-theme="light" class="@yield('html_class')">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'CoisasComGosto')</title>
@php($description = $__env->yieldContent('description', 'Peças que guardam a nossa terra: madeira e tecido trabalhados um a um, com os motivos que atravessam gerações no Alto Minho.'))
    <meta name="description" content="{!! $description !!}">
    <meta property="og:title" content="@yield('title', 'CoisasComGosto')">
    <meta property="og:description" content="{!! $description !!}">
    <meta property="og:image" content="@yield('image', url('/static/img/hero-lid.jpg'))">
    <meta property="og:type" content="website">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#1F3864">
    <link href="/static/img/logo.png" rel="icon" type="image/png">
    <link href="/static/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="/static/css/theme.css" rel="stylesheet">
    @yield('styles')
    <script src="/static/fontawesome/a38dd6e785.js" crossorigin="anonymous"></script>
    @yield('head')
</head>

<body class="@yield('body_class')">
    <a class="skip-link" href="#main">Saltar para o conteúdo</a>
    @include('components.loader')

    @yield('body')

    <script src="/static/bootstrap/bootstrap.bundle.min.js"></script>

    <script type="module" src="/static/js/store/loader.js"></script>
    @yield('scripts')
</body>

</html>
