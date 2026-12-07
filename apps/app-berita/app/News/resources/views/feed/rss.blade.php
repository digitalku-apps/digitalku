{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:media="http://search.yahoo.com/mrss/">
<channel>
    <title>{{ $judul }}</title>
    <link>{{ $tautan }}</link>
    <description>{{ $deskripsi }}</description>
    <language>{{ str_replace('_', '-', app()->getLocale()) }}</language>
    <atom:link href="{{ $self }}" rel="self" type="application/rss+xml" />
    @if ($artikel->isNotEmpty())<lastBuildDate>{{ $artikel->first()->diterbitkan_at?->toRssString() }}</lastBuildDate>@endif
    @foreach ($artikel as $a)
        @php($url = \App\News\Situs\Portal::artikelUrl($a))
        <item>
            <title>{{ $a->judul }}</title>
            <link>{{ $url }}</link>
            <guid isPermaLink="true">{{ $url }}</guid>
            <pubDate>{{ $a->diterbitkan_at?->toRssString() }}</pubDate>
            @if ($a->byline())<dc:creator>{{ $a->byline() }}</dc:creator>@endif
            @if ($a->category)<category>{{ $a->category->nama }}</category>@endif
            @if ($a->ringkasan)<description>{{ $a->ringkasan }}</description>@endif
            @if ($a->gambarUrl())<media:content url="{{ url($a->gambarUrl()) }}" medium="image" />@endif
        </item>
    @endforeach
</channel>
</rss>
