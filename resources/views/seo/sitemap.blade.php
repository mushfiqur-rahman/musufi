{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
<url><loc>{{ route('home') }}</loc></url>
<url><loc>{{ route('products.index') }}</loc></url>
<url><loc>{{ route('faq') }}</loc></url>
<url><loc>{{ route('contact') }}</loc></url>
<url><loc>{{ route('track') }}</loc></url>
@foreach ($categories as $c)<url><loc>{{ route('category', $c) }}</loc><lastmod>{{ $c->updated_at->toDateString() }}</lastmod></url>
@endforeach
@foreach ($products as $p)<url><loc>{{ route('products.show', $p) }}</loc><lastmod>{{ $p->activeVariants->max('updated_at')->max($p->updated_at)->toDateString() }}</lastmod>@foreach ($p->images as $i)<image:image><image:loc>{{ url($i->url()) }}</image:loc></image:image>@endforeach</url>
@endforeach
@foreach ($pages as $p)<url><loc>{{ route('page', $p) }}</loc><lastmod>{{ $p->updated_at->toDateString() }}</lastmod></url>
@endforeach
@if ($posts->isNotEmpty())<url><loc>{{ route('blog') }}</loc><lastmod>{{ $posts->max('updated_at')->toDateString() }}</lastmod></url>
@endif
@foreach ($posts as $p)<url><loc>{{ route('blog.show', $p) }}</loc><lastmod>{{ $p->updated_at->toDateString() }}</lastmod>@if ($p->imageUrl())<image:image><image:loc>{{ url($p->imageUrl()) }}</image:loc></image:image>@endif</url>
@endforeach
</urlset>
