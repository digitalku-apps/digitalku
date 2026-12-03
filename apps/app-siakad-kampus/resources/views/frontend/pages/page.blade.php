@extends(theme_layout($layout ?? null, 'page'))

@section('content')
    <h1>{{ $halaman['judul'] }}</h1>
    @if ($halaman['gambar'])<p><img src="{{ $halaman['gambar'] }}" alt="" style="max-inline-size: 100%"></p>@endif
    <div>{{ $halaman['isi'] }}</div>
@endsection
