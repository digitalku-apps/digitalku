{{-- Fallback institution page (theme contract: theme::pages.lembaga-detail). Vars: $lembaga (+ deskripsi, pengurus). --}}
@extends(theme_layout($layout ?? null, 'lembaga-detail'))

@section('content')
    @if ($lembaga['logo'])<img src="{{ $lembaga['logo'] }}" alt="" style="max-inline-size:6rem">@endif
    <h1 data-lembaga-detail>{{ $lembaga['nama'] }} @if ($lembaga['singkatan'])<span class="fb-meta">({{ $lembaga['singkatan'] }})</span>@endif</h1>
    {{ $lembaga['deskripsi'] }}
    @if ($lembaga['pengurus'])
        <h2>{{ __('desa::desa.situs.pengurus') }}</h2>
        <div class="fb-grid" data-pengurus>
            @foreach ($lembaga['pengurus'] as $p)
                <figure style="margin:0">@if ($p['foto'])<img src="{{ $p['foto'] }}" alt="" loading="lazy">@endif
                    <figcaption><strong>{{ $p['nama'] }}</strong><br><span class="fb-meta">{{ $p['jabatan'] }}</span></figcaption></figure>
            @endforeach
        </div>
    @endif
@endsection
