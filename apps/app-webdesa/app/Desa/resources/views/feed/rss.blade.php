{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:media="http://search.yahoo.com/mrss/">
<channel>
    <title>{{ $judul }}</title>
    <link>{{ $tautan }}</link>
    <description>{{ $deskripsi }}</description>
    <language>{{ str_replace('_', '-', app()->getLocale()) }}</language>
    <atom:link href="{{ $self }}" rel="self" type="application/rss+xml" />
    @if ($kabar->isNotEmpty())<lastBuildDate>{{ $kabar->first()->diterbitkan_at?->toRssString() }}</lastBuildDate>@endif
    @foreach ($kabar as $k)
        @php($url = \App\Desa\Situs\Situs::kabarUrl($k))
        <item>
            <title>{{ $k->judul }}</title>
            <link>{{ $url }}</link>
            <guid isPermaLink="true">{{ $url }}</guid>
            <pubDate>{{ $k->diterbitkan_at?->toRssString() }}</pubDate>
            @if ($k->kategori)<category>{{ $k->kategori->nama }}</category>@endif
            @if ($k->ringkasan)<description>{{ $k->ringkasan }}</description>@endif
            @if ($k->gambarUrl())<media:content url="{{ url($k->gambarUrl()) }}" medium="image" />@endif
        </item>
    @endforeach
</channel>
</rss>
