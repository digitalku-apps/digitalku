<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Http;

use App\Shop\Pelanggan\Models\Address;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pesanan\Models\Order;
use App\Shop\Support\Url;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Signed-in customer area: profile, password, addresses, account deletion. */
final class AkunController
{
    /** @return list<array{label: string, url: string, aktif: bool}> */
    public static function menu(string $aktif): array
    {
        return collect(['akun' => 'ringkasan', 'akun.pesanan' => 'pesanan', 'akun.alamat' => 'alamat', 'akun.wishlist' => 'wishlist', 'akun.unduhan' => 'unduhan'])
            ->map(fn (string $label, string $route) => [
                'label' => __('shop::shop.akun.menu.'.$label),
                'url' => Url::to($route),
                'aktif' => $route === $aktif,
            ])->values()->all();
    }

    public function index(): View
    {
        $c = $this->customer();

        return view('theme::pages.account', [
            'title' => __('shop::shop.akun.title'),
            'menuAkun' => self::menu('akun'),
            'pelanggan' => ['nama' => $c->nama, 'email' => $c->email, 'telepon' => $c->telepon, 'sejak' => $c->created_at->translatedFormat('j F Y')],
            'alamatUtama' => ($a = $c->alamatUtama()) !== null ? self::alamat($a) : null,
            'aksi' => [
                'profil' => Url::to('akun.profil'),
                'password' => Url::to('akun.password'),
                'hapus' => Url::to('akun.hapus'),
                'keluar' => Url::to('akun.keluar'),
                'alamat' => Url::to('akun.alamat'),
            ],
        ]);
    }

    public function profil(Request $request): RedirectResponse
    {
        $c = $this->customer();
        $data = $request->validateWithBag('profil', [
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', Rule::unique('shop_customers', 'email')->ignore($c->id)],
            'telepon' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
        ]);
        $data['email'] = Str::lower($data['email']);
        $emailBerubah = $data['email'] !== $c->email;

        $c->fill($data);
        if ($emailBerubah) {
            $c->email_verified_at = null;
        }
        $c->save();

        if ($emailBerubah) {
            AuthController::kirimVerifikasi($c);

            return redirect()->to(Url::to('akun.verifikasi'));
        }

        return back()->with('status', __('shop::shop.akun.profil_tersimpan'));
    }

    public function password(Request $request): RedirectResponse
    {
        $c = $this->customer();
        $data = $request->validateWithBag('password', [
            'password_lama' => ['required', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);
        if (! Hash::check($data['password_lama'], $c->password)) {
            throw ValidationException::withMessages(['password_lama' => __('shop::shop.akun.password_salah')])->errorBag('password');
        }

        $c->forceFill(['password' => $data['password'], 'remember_token' => Str::random(60)])->save();
        $request->session()->regenerate();

        return back()->with('status', __('shop::shop.akun.password_tersimpan'));
    }

    public function hapus(Request $request): RedirectResponse
    {
        $c = $this->customer();
        $data = $request->validateWithBag('hapus', ['password_hapus' => ['required', 'string']]);
        if (! Hash::check($data['password_hapus'], $c->password)) {
            throw ValidationException::withMessages(['password_hapus' => __('shop::shop.akun.password_salah')])->errorBag('hapus');
        }

        Auth::guard('customer')->logout();
        $c->anonimkan();
        $request->session()->regenerateToken();

        return redirect()->to(Url::to('home'))->with('status', __('shop::shop.akun.terhapus'));
    }

    public function pesanan(): View
    {
        $c = $this->customer();
        $orders = Order::query()->where('customer_id', $c->id)->latest('id')->paginate(20);

        return view('theme::pages.account-orders', [
            'title' => __('shop::shop.akun.menu.pesanan'),
            'menuAkun' => self::menu('akun.pesanan'),
            'pesanan' => $orders->getCollection()->map(fn (Order $o) => [
                'nomor' => $o->nomor,
                'tanggal' => $o->created_at->copy()->timezone((string) setting('general.regional.timezone', config('app.timezone')))->translatedFormat('j F Y'),
                'status' => $o->status,
                'status_label' => $o->statusLabel(),
                'total' => $o->totalLabel(),
                'url' => $o->url(),
            ])->values()->all(),
            'paginator' => $orders,
        ]);
    }

    public function alamatIndex(): View
    {
        $c = $this->customer();

        return view('theme::pages.account-addresses', [
            'title' => __('shop::shop.akun.menu.alamat'),
            'menuAkun' => self::menu('akun.alamat'),
            'alamat' => $c->addresses()->get()->map(fn (Address $a) => self::alamat($a))->values()->all(),
            'aksi' => Url::to('akun.alamat.simpan'),
        ]);
    }

    public function alamatSimpan(Request $request): RedirectResponse
    {
        $c = $this->customer();
        abort_if($c->addresses()->count() >= 20, 422, __('shop::shop.akun.alamat_batas'));
        $address = $c->addresses()->create($this->validasiAlamat($request));
        if ($request->boolean('utama') || $c->addresses()->count() === 1) {
            $address->jadikanUtama();
        }

        return redirect()->to(Url::to('akun.alamat'))->with('status', __('shop::shop.akun.alamat_tersimpan'));
    }

    public function alamatUbah(Request $request): RedirectResponse
    {
        $address = $this->milik($request);
        $address->update($this->validasiAlamat($request));
        if ($request->boolean('utama')) {
            $address->jadikanUtama();
        }

        return redirect()->to(Url::to('akun.alamat'))->with('status', __('shop::shop.akun.alamat_tersimpan'));
    }

    public function alamatUtama(Request $request): RedirectResponse
    {
        $this->milik($request)->jadikanUtama();

        return redirect()->to(Url::to('akun.alamat'))->with('status', __('shop::shop.akun.alamat_tersimpan'));
    }

    public function alamatHapus(Request $request): RedirectResponse
    {
        $address = $this->milik($request);
        $wasMain = $address->utama;
        $address->delete();
        if ($wasMain) {
            $this->customer()->addresses()->first()?->jadikanUtama();
        }

        return redirect()->to(Url::to('akun.alamat'))->with('status', __('shop::shop.akun.alamat_terhapus'));
    }

    /** @return array{id: int, label: string|null, penerima: string, telepon: string, alamat: string, provinsi: string, kota: string, kecamatan: string|null, kode_pos: string|null, ringkas: string, utama: bool, ubah: string, hapus: string, jadikan_utama: string} */
    public static function alamat(Address $a): array
    {
        return [
            'id' => $a->id,
            'label' => $a->label,
            'penerima' => $a->penerima,
            'telepon' => $a->telepon,
            'alamat' => $a->alamat,
            'provinsi' => $a->provinsi,
            'kota' => $a->kota,
            'kecamatan' => $a->kecamatan,
            'kode_pos' => $a->kode_pos,
            'ringkas' => $a->ringkas(),
            'utama' => $a->utama,
            'ubah' => Url::to('akun.alamat.ubah', ['alamat' => $a->id]),
            'hapus' => Url::to('akun.alamat.hapus', ['alamat' => $a->id]),
            'jadikan_utama' => Url::to('akun.alamat.utama', ['alamat' => $a->id]),
        ];
    }

    /** @return array<string, mixed> */
    private function validasiAlamat(Request $request): array
    {
        return $request->validateWithBag('alamat', [
            'label' => ['nullable', 'string', 'max:50'],
            'penerima' => ['required', 'string', 'max:150'],
            'telepon' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'alamat' => ['required', 'string', 'max:500'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10', 'regex:/^[0-9A-Za-z -]{3,10}$/'],
        ]);
    }

    /** Address of the signed-in customer only; others get 404. Read by name: localized routes put {locale} first. */
    private function milik(Request $request): Address
    {
        return $this->customer()->addresses()->whereKey((int) $request->route('alamat'))->firstOrFail();
    }

    private function customer(): Customer
    {
        $c = Pelanggan::current();
        abort_if($c === null, 403);

        return $c;
    }
}
