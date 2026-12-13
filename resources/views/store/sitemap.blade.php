{{-- Split so no literal opening tag reaches Blade: with short_open_tag on (as in the FrankenPHP image) it reads as PHP and the line goes uncompiled. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach (['store.home', 'store.products', 'store.terms', 'store.privacy'] as $page)
    <url><loc>{{ route($page) }}</loc></url>
@endforeach
@foreach ($products as $product)
    <url>
        <loc>{{ route('store.product', $product->id) }}</loc>
@foreach ($product->variants->flatMap->images->pluck('url')->unique() as $url)
        <image:image><image:loc>{{ url($url) }}</image:loc></image:image>
@endforeach
    </url>
@endforeach
</urlset>
