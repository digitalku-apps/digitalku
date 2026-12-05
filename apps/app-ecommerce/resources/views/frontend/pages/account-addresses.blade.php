{{-- Fallback saved addresses (theme contract: theme::pages.account-addresses).
     Vars: $menuAkun, $aksi (create URL), $alamat: list of {id, label, penerima, telepon, alamat, provinsi, kota, kecamatan,
     kode_pos, ringkas, utama, ubah (PUT), hapus (DELETE), jadikan_utama (POST)}. Error bag: alamat. --}}
@extends(theme_layout($layout ?? null, 'account'))

@php($f = fn (string $k) => __('shop::shop.akun.alamat.'.$k))

@section('content')
    <h1>{{ __('shop::shop.akun.menu.alamat') }}</h1>
    @include('frontend.partials.account-menu')
    @include('frontend.partials.account-status', ['bag' => 'alamat'])

    @forelse ($alamat as $a)
        <article data-akun-alamat="{{ $a['id'] }}">
            <h2>{{ $a['label'] ?: $a['penerima'] }} @if ($a['utama'])<small data-utama>({{ __('shop::shop.akun.utama') }})</small>@endif</h2>
            <p><strong>{{ $a['penerima'] }}</strong> · {{ $a['telepon'] }}<br>{{ $a['ringkas'] }}</p>
            <details>
                <summary>{{ __('shop::shop.akun.ubah') }}</summary>
                @include('frontend.partials.account-address-form', ['url' => $a['ubah'], 'method' => 'PUT', 'nilai' => $a])
            </details>
            @unless ($a['utama'])
                <form method="post" action="{{ $a['jadikan_utama'] }}">@csrf <button type="submit">{{ __('shop::shop.akun.jadikan_utama') }}</button></form>
            @endunless
            <form method="post" action="{{ $a['hapus'] }}" onsubmit="return confirm(@js(__('shop::shop.akun.alamat_hapus_confirm')))">
                @csrf @method('DELETE') <button type="submit">{{ __('shop::shop.akun.hapus_alamat') }}</button>
            </form>
        </article>
    @empty
        <p>{{ __('shop::shop.akun.alamat_kosong') }}</p>
    @endforelse

    <section>
        <h2>{{ __('shop::shop.akun.tambah_alamat') }}</h2>
        @include('frontend.partials.account-address-form', ['url' => $aksi, 'method' => 'POST', 'nilai' => []])
    </section>
@endsection
