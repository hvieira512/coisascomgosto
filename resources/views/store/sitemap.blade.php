{{-- Split so no literal opening tag reaches Blade: with short_open_tag on (as in the FrankenPHP image) it reads as PHP and the line goes uncompiled. --}}
{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach (['store.home', 'store.products', 'store.terms', 'store.privacy'] as $page)
    <url><loc>{{ route($page) }}</loc></url>
@endforeach
@foreach ($productIds as $id)
    <url><loc>{{ route('store.product', $id) }}</loc></url>
@endforeach
</urlset>
