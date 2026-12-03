<!DOCTYPE html>
<html lang="pt" data-bs-theme="light" class="@yield('html_class')">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Coisas com Gosto')</title>
@php($description = $__env->yieldContent('description', 'Artesanato com alma minhota: artefactos em madeira decorados com motivos de inspiração na Filigrana, nos Bordados e nos Lenços.'))
    <meta name="description" content="{!! $description !!}">
    <meta property="og:title" content="@yield('title', 'Coisas com Gosto')">
    <meta property="og:description" content="{!! $description !!}">
    <meta property="og:image" content="@yield('image', url('/static/img/hero-lid.jpg'))">
    <meta property="og:type" content="website">
    {{-- Without the query: a filtered or colour-chosen address is the same page. --}}
    <meta property="og:url" content="{{ url()->current() }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#F5F7FA">
    <link href="/static/img/logo.png" rel="icon" type="image/png">
    <link href="/static/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link rel="preload" href="/static/fonts/dm-sans-latin-opsz-normal.woff2" as="font" type="font/woff2" crossorigin>
    <link href="/static/css/theme.css" rel="stylesheet">
    @yield('styles')
    @yield('head')
</head>

<body class="@yield('body_class')">
    <a class="skip-link" href="#main">Saltar para o conteúdo</a>

    @yield('body')

    <script src="/static/bootstrap/bootstrap.bundle.min.js"></script>

    @yield('scripts')
</body>

</html>
