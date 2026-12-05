<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Http;

use App\Shop\Keranjang\Keranjang;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Support\Url;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Store account sign-up, sign-in, email verification and password reset (spec 30 §6). */
final class AuthController
{
    public static function registrasiAktif(): bool
    {
        return (bool) setting('toko.pesanan.registrasi', true);
    }

    /** @return array<string, string|null> */
    public static function tautan(): array
    {
        return [
            'beranda' => Url::to('home'),
            'masuk' => Url::to('akun.masuk'),
            'daftar' => self::registrasiAktif() ? Url::to('akun.daftar') : null,
            'lupa' => Url::to('akun.lupa'),
        ];
    }

    public function masuk(): View
    {
        return view('theme::pages.account-login', [
            'title' => __('shop::shop.akun.masuk'),
            'aksi' => Url::to('akun.masuk.kirim'),
            'tautan' => self::tautan(),
        ]);
    }

    public function prosesMasuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);
        $data['email'] = Str::lower($data['email']);
        $key = 'shop-masuk:'.$data['email'].'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('shop::shop.akun.terlalu_sering', ['detik' => RateLimiter::availableIn($key)])]);
        }

        $guard = Auth::guard('customer');
        if (! $guard->attempt(['email' => $data['email'], 'password' => $data['password'], 'aktif' => true], $request->boolean('ingat'))) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('shop::shop.akun.gagal_masuk')]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $customer = Pelanggan::current();
        if ($customer !== null) {
            $customer->forceFill(['login_terakhir_at' => now()])->saveQuietly();
            app(Keranjang::class)->gabung($customer);
        }

        return redirect()->to((string) $request->session()->pull(Pelanggan::INTENDED, Url::to('akun')));
    }

    public function keluar(Request $request): RedirectResponse
    {
        // Only the customer guard: an admin signed in on the same browser stays signed in.
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();

        return redirect()->to(Url::to('home'));
    }

    public function daftar(): View
    {
        abort_unless(self::registrasiAktif(), 404);

        return view('theme::pages.account-register', [
            'title' => __('shop::shop.akun.daftar'),
            'aksi' => Url::to('akun.daftar.kirim'),
            'tautan' => self::tautan(),
        ]);
    }

    public function prosesDaftar(Request $request): RedirectResponse
    {
        abort_unless(self::registrasiAktif(), 404);
        // Bots fill every field; people never see this one.
        if ((string) $request->input('situs_web', '') !== '') {
            return redirect()->to(Url::to('akun.daftar'));
        }
        $key = 'shop-daftar:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['email' => __('shop::shop.akun.terlalu_sering', ['detik' => RateLimiter::availableIn($key)])]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255', 'unique:shop_customers,email'],
            'telepon' => ['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
            'setuju' => ['accepted'],
        ]);
        RateLimiter::hit($key, 3600);

        $customer = Customer::query()->create([
            'nama' => $data['nama'],
            'email' => Str::lower($data['email']),
            'telepon' => $data['telepon'] ?? null,
            'password' => $data['password'],
        ]);
        Auth::guard('customer')->login($customer);
        $request->session()->regenerate();
        app(Keranjang::class)->gabung($customer);
        self::kirimVerifikasi($customer);

        return redirect()->to(Url::to('akun.verifikasi'));
    }

    public function verifikasi(): View|RedirectResponse
    {
        $customer = Pelanggan::current();
        if ($customer?->hasVerifiedEmail()) {
            return redirect()->to(Url::to('akun'));
        }

        return view('theme::pages.account-verify', [
            'title' => __('shop::shop.akun.verifikasi'),
            'email' => $customer?->email,
            'aksi' => Url::to('akun.verifikasi.kirim'),
            'keluar' => Url::to('akun.keluar'),
            'tautan' => self::tautan(),
        ]);
    }

    public function kirimUlang(Request $request): RedirectResponse
    {
        $customer = Pelanggan::current();
        abort_if($customer === null, 403);
        $key = 'shop-verifikasi:'.$customer->id;
        if (! $customer->hasVerifiedEmail() && ! RateLimiter::tooManyAttempts($key, 3)) {
            RateLimiter::hit($key, 600);
            self::kirimVerifikasi($customer);
        }

        return back()->with('status', __('shop::shop.akun.verifikasi_terkirim'));
    }

    public function cekVerifikasi(Request $request): RedirectResponse
    {
        // read by name: localized routes put {locale} first
        $id = (int) $request->route('id');
        $hash = (string) $request->route('hash');
        $customer = Customer::query()->where('aktif', true)->findOrFail($id);
        abort_unless(hash_equals(sha1($customer->getEmailForVerification()), $hash), 403);
        $current = Pelanggan::current();
        abort_if($current !== null && $current->id !== $customer->id, 403);

        $target = $current ?? $customer;
        if (! $target->hasVerifiedEmail()) {
            $target->markEmailAsVerified();
        }

        return redirect()->to(Url::to($current !== null ? 'akun' : 'akun.masuk'))->with('status', __('shop::shop.akun.terverifikasi'));
    }

    public function lupa(): View
    {
        return view('theme::pages.account-forgot', [
            'title' => __('shop::shop.akun.lupa'),
            'aksi' => Url::to('akun.lupa.kirim'),
            'tautan' => self::tautan(),
        ]);
    }

    public function kirimLupa(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $key = 'shop-lupa:'.$request->ip();
        if (! RateLimiter::tooManyAttempts($key, 5)) {
            RateLimiter::hit($key, 600);
            rescue(fn () => Password::broker('customers')->sendResetLink(['email' => Str::lower($data['email']), 'aktif' => true]));
        }

        // Same answer whether or not the address has an account.
        return back()->with('status', __('shop::shop.akun.lupa_terkirim'));
    }

    public function reset(Request $request): View
    {
        return view('theme::pages.account-reset', [
            'title' => __('shop::shop.akun.reset'),
            'aksi' => Url::to('akun.reset.kirim'),
            'token' => (string) $request->route('token'),
            'email' => (string) $request->query('email', ''),
            'tautan' => self::tautan(),
        ]);
    }

    public function simpanReset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ]);

        $status = Password::broker('customers')->reset(
            ['email' => Str::lower($data['email']), 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
            function (Customer $customer, string $password) {
                $customer->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                // The link proves ownership of the address.
                if (! $customer->hasVerifiedEmail()) {
                    $customer->markEmailAsVerified();
                }
                event(new PasswordReset($customer));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('shop::shop.akun.reset_gagal')]);
        }

        return redirect()->to(Url::to('akun.masuk'))->with('status', __('shop::shop.akun.reset_berhasil'));
    }

    /** A failing mail server must not break sign-up; the customer can resend. */
    public static function kirimVerifikasi(Customer $customer): void
    {
        rescue(fn () => $customer->sendEmailVerificationNotification());
    }
}
