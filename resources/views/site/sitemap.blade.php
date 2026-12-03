{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<url><loc>{{ route('public.home') }}</loc><changefreq>daily</changefreq><priority>1.0</priority></url>
<url><loc>{{ route('public.listings') }}</loc><changefreq>daily</changefreq><priority>0.9</priority></url>
<url><loc>{{ route('public.about') }}</loc><priority>0.4</priority></url>
@foreach($sectors as $s)<url><loc>{{ route('public.area', $s) }}</loc><changefreq>weekly</changefreq><priority>0.7</priority></url>
@endforeach
@foreach($props as $p)<url><loc>{{ route('public.property', $p->slug) }}</loc><lastmod>{{ $p->updated_at->toAtomString() }}</lastmod><priority>0.8</priority></url>
@endforeach
</urlset>
