<?php

use App\Shop\Pelanggan\Livewire\PelangganTable;
use App\Shop\Pelanggan\Models\Address;
use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Pelanggan\Notifications\ResetPasswordPelanggan;
use App\Shop\Pelanggan\Notifications\VerifikasiEmailPelanggan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function daftarInput(array $override = []): array
{
    return $override + ['nama' => 'Sari', 'email' => 'Sari@Contoh.test', 'telepon' => '0812 3456 789', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123', 'setuju' => '1'];
}

it('registers a customer on the customer guard, separate from admin users, and asks for email verification', function () {
    Notification::fake();

    $this->get('/akun/daftar')->assertOk()->assertSee('data-akun-daftar', false)->assertSee('name="situs_web"', false);
    $this->post('/akun/daftar', daftarInput())->assertRedirect('/akun/verifikasi');

    $c = Customer::query()->sole();
    expect($c->email)->toBe('sari@contoh.test')
        ->and($c->hasVerifiedEmail())->toBeFalse()
        ->and(Hash::check('Rahasia123', $c->password))->toBeTrue();
    $this->assertAuthenticatedAs($c, 'customer');
    $this->assertGuest('web');
    Notification::assertSentTo($c, VerifikasiEmailPelanggan::class);

    // not verified yet: the account area sends back to the notice
    $this->get('/akun')->assertRedirect('/akun/verifikasi');
    $this->get('/akun/verifikasi')->assertOk()->assertSee('sari@contoh.test');

    // the signed link verifies
    $this->get(VerifikasiEmailPelanggan::link($c))->assertRedirect('/akun');
    expect($c->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->get('/akun')->assertOk()->assertSee(__('shop::shop.akun.halo', ['nama' => 'Sari']));
});

it('rejects tampered verification links and duplicate emails, and traps bots', function () {
    Notification::fake();
    $c = pelanggan(['email_verified_at' => null]);

    $this->get(str_replace('/'.sha1($c->email), '/'.sha1('lain@x.test'), VerifikasiEmailPelanggan::link($c)))->assertForbidden();
    $this->get(route('akun.verifikasi.cek', ['id' => $c->id, 'hash' => sha1($c->email)]))->assertForbidden(); // unsigned
    expect($c->fresh()->hasVerifiedEmail())->toBeFalse();

    $this->post('/akun/daftar', daftarInput(['email' => $c->email]))->assertSessionHasErrors('email');
    $this->post('/akun/daftar', daftarInput(['email' => 'bot@x.test', 'situs_web' => 'http://spam']))->assertRedirect('/akun/daftar');
    expect(Customer::query()->where('email', 'bot@x.test')->exists())->toBeFalse();
});

it('hides sign-up when registration is turned off in settings', function () {
    settings()->set('toko.pesanan.registrasi', false);

    $this->get('/akun/daftar')->assertNotFound();
    $this->post('/akun/daftar', daftarInput())->assertNotFound();
    $this->get('/akun/masuk')->assertOk()->assertDontSee('/akun/daftar');
});

it('signs customers in and out without touching an admin session, and blocks inactive accounts', function () {
    $c = pelanggan(['email' => 'beli@x.test']);
    $admin = shopUser('manajer-toko');
    $this->actingAs($admin);

    $this->post('/akun/masuk', ['email' => 'beli@x.test', 'password' => 'salah'])->assertSessionHasErrors('email');
    $this->assertGuest('customer');

    $this->post('/akun/masuk', ['email' => 'BELI@x.test', 'password' => 'Rahasia123'])->assertRedirect('/akun');
    $this->assertAuthenticatedAs($c, 'customer');
    expect($c->fresh()->login_terakhir_at)->not->toBeNull();
    $this->get('/akun/masuk')->assertRedirect('/akun'); // guests only

    $this->post('/akun/keluar')->assertRedirect('/');
    $this->assertGuest('customer');
    $this->assertAuthenticatedAs($admin, 'web');

    $c->forceFill(['aktif' => false])->save();
    $this->post('/akun/masuk', ['email' => 'beli@x.test', 'password' => 'Rahasia123'])->assertSessionHasErrors('email');
    $this->assertGuest('customer');
});

it('throttles repeated failed sign-ins', function () {
    pelanggan(['email' => 'beli@x.test']);
    foreach (range(1, 5) as $i) {
        $this->post('/akun/masuk', ['email' => 'beli@x.test', 'password' => 'salah']);
    }
    $this->post('/akun/masuk', ['email' => 'beli@x.test', 'password' => 'Rahasia123'])->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toContain(explode(':', __('shop::shop.akun.terlalu_sering'))[0]);
    $this->assertGuest('customer');
});

it('logs out a deactivated customer on the next request and remembers where they were going', function () {
    $c = pelanggan();
    $this->get('/akun/alamat')->assertRedirect('/akun/masuk');
    $this->post('/akun/masuk', ['email' => $c->email, 'password' => 'Rahasia123'])->assertRedirect(url('/akun/alamat'));

    $c->forceFill(['aktif' => false])->save();
    $this->app['auth']->forgetGuards(); // next request loads the account again
    $this->get('/akun')->assertRedirect('/akun/masuk');
    $this->assertGuest('customer');
});

it('resets a forgotten password through the customer broker without revealing which emails exist', function () {
    Notification::fake();
    $c = pelanggan(['email' => 'lupa@x.test', 'email_verified_at' => null]);

    $this->post('/akun/lupa-password', ['email' => 'tidakada@x.test'])->assertSessionHas('status', __('shop::shop.akun.lupa_terkirim'));
    $this->post('/akun/lupa-password', ['email' => 'lupa@x.test'])->assertSessionHas('status', __('shop::shop.akun.lupa_terkirim'));

    $token = null;
    Notification::assertSentTo($c, ResetPasswordPelanggan::class, function (ResetPasswordPelanggan $n) use (&$token, $c) {
        $token = $n->token;

        return str_contains($n->toMail($c)->actionUrl, '/akun/reset-password/'.$n->token);
    });

    $this->get('/akun/reset-password/'.$token.'?email=lupa@x.test')->assertOk()->assertSee('value="'.$token.'"', false);
    $this->post('/akun/reset-password', ['token' => 'salah', 'email' => 'lupa@x.test', 'password' => 'BaruSekali1', 'password_confirmation' => 'BaruSekali1'])
        ->assertSessionHasErrors('email');
    $this->post('/akun/reset-password', ['token' => $token, 'email' => 'lupa@x.test', 'password' => 'BaruSekali1', 'password_confirmation' => 'BaruSekali1'])
        ->assertRedirect('/akun/masuk');

    $c->refresh();
    expect(Hash::check('BaruSekali1', $c->password))->toBeTrue()->and($c->hasVerifiedEmail())->toBeTrue();
});

it('updates the profile, re-verifies a changed email and changes the password', function () {
    Notification::fake();
    $c = pelanggan();
    $this->actingAs($c, 'customer');

    $this->put('/akun/profil', ['nama' => 'Nama Baru', 'email' => $c->email, 'telepon' => '0811122'])->assertSessionHas('status');
    expect($c->fresh()->nama)->toBe('Nama Baru');

    $this->put('/akun/password', ['password_lama' => 'salah', 'password' => 'BaruSekali1', 'password_confirmation' => 'BaruSekali1'])
        ->assertSessionHasErrorsIn('password', 'password_lama');
    $this->put('/akun/password', ['password_lama' => 'Rahasia123', 'password' => 'BaruSekali1', 'password_confirmation' => 'BaruSekali1'])->assertSessionHas('status');
    expect(Hash::check('BaruSekali1', $c->fresh()->password))->toBeTrue();

    $this->put('/akun/profil', ['nama' => 'Nama Baru', 'email' => 'baru@x.test'])->assertRedirect('/akun/verifikasi');
    expect($c->fresh()->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($c, VerifikasiEmailPelanggan::class);
});

it('manages saved addresses with exactly one main address and never exposes other customers addresses', function () {
    $c = pelanggan();
    $lain = pelanggan();
    $milikLain = $lain->addresses()->create(alamatInput(['penerima' => 'Orang Lain']));
    $this->actingAs($c, 'customer');

    $this->post('/akun/alamat', alamatInput(['label' => 'Rumah']))->assertRedirect('/akun/alamat');
    $this->post('/akun/alamat', alamatInput(['label' => 'Kantor', 'utama' => '1']))->assertRedirect('/akun/alamat');
    [$rumah, $kantor] = $c->addresses()->reorder('id')->get()->all();
    expect($rumah->fresh()->utama)->toBeFalse()->and($kantor->fresh()->utama)->toBeTrue();

    $this->post("/akun/alamat/{$rumah->id}/utama")->assertRedirect();
    expect($rumah->fresh()->utama)->toBeTrue()->and($kantor->fresh()->utama)->toBeFalse();

    $this->get('/akun/alamat')->assertOk()->assertSee('data-akun-alamat="'.$rumah->id.'"', false)->assertDontSee('Orang Lain');
    $this->get('/akun')->assertSee('Jl. Merdeka 1, Bandung, Jawa Barat, 40111');

    $this->put("/akun/alamat/{$milikLain->id}", alamatInput(['penerima' => 'Diretas']))->assertNotFound();
    $this->delete("/akun/alamat/{$milikLain->id}")->assertNotFound();
    $this->post("/akun/alamat/{$milikLain->id}/utama")->assertNotFound();
    expect($milikLain->fresh()->penerima)->toBe('Orang Lain');

    $this->post('/akun/alamat', alamatInput(['telepon' => 'abc', 'provinsi' => '']))->assertSessionHasErrorsIn('alamat', ['telepon', 'provinsi']);

    // deleting the main address promotes another one
    $this->delete("/akun/alamat/{$rumah->id}")->assertRedirect();
    expect($kantor->fresh()->utama)->toBeTrue()->and(Address::query()->where('customer_id', $c->id)->count())->toBe(1);
});

it('deletes the account by erasing personal data but keeping the row', function () {
    $c = pelanggan(['email' => 'hapus@x.test', 'telepon' => '0812']);
    $c->addresses()->create(alamatInput());
    $this->actingAs($c, 'customer');

    $this->delete('/akun', ['password_hapus' => 'salah'])->assertSessionHasErrorsIn('hapus', 'password_hapus');
    $this->delete('/akun', ['password_hapus' => 'Rahasia123'])->assertRedirect('/');
    $this->assertGuest('customer');

    $row = Customer::withTrashed()->find($c->id);
    expect($row->trashed())->toBeTrue()
        ->and($row->email)->not->toContain('hapus@')
        ->and($row->telepon)->toBeNull()
        ->and($row->aktif)->toBeFalse()
        ->and(Address::query()->where('customer_id', $c->id)->count())->toBe(0);
    // the email can be used again
    $this->post('/akun/daftar', daftarInput(['email' => 'hapus@x.test']))->assertRedirect('/akun/verifikasi');
});

it('serves account pages under a language prefix', function () {
    $c = pelanggan();
    $this->get('/en/akun/masuk')->assertOk()->assertSee(__('shop::shop.akun.masuk', [], 'en'))->assertSee('/en/akun/masuk', false);
    $this->actingAs($c, 'customer')->get('/en/akun/alamat')->assertOk()->assertSee('/en/akun/alamat', false);
});

it('lists customers for admins and lets the store manager deactivate them', function () {
    $c = pelanggan(['nama' => 'Pembeli Setia']);

    $cs = shopUser('cs');
    $this->actingAs($cs)->get(route('dk.shop.admin.pelanggan'))->assertOk()->assertSee(__('shop::shop.pelanggan.title'));
    expect($cs->can('shop.pelanggan.update'))->toBeFalse();
    $this->actingAs(shopUser('staf-gudang'))->get(route('dk.shop.admin.pelanggan'))->assertForbidden();

    $this->actingAs(shopUser('manajer-toko'));
    Livewire::test(PelangganTable::class)->assertSee('Pembeli Setia')->call('runAction', 'nonaktifkan', $c->id);
    expect($c->fresh()->aktif)->toBeFalse();
});
