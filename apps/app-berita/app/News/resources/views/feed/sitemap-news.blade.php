{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
@foreach ($artikel as $a)
    <url>
        <loc>{{ \App\News\Situs\Portal::artikelUrl($a, \Digitalku\Core\Localization\Locales::default()) }}</loc>
        <news:news>
            <news:publication><news:name>{{ $publikasi }}</news:name><news:language>{{ $bahasa }}</news:language></news:publication>
            <news:publication_date>{{ $a->diterbitkan_at?->toAtomString() }}</news:publication_date>
            <news:title>{{ $a->judul }}</news:title>
        </news:news>
    </url>
@endforeach
</urlset>
