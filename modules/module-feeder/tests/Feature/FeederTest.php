<?php

use Digitalku\Modules\Feeder\Contracts\FeederEntity;
use Digitalku\Modules\Feeder\FeederClient;
use Digitalku\Modules\Feeder\FeederException;
use Digitalku\Modules\Feeder\Livewire\FeederPage;
use Digitalku\Modules\Feeder\Models\Log;
use Digitalku\Modules\Feeder\Models\MapRecord;
use Digitalku\Modules\Feeder\Models\Run;
use Digitalku\Modules\Feeder\Sync;
use Digitalku\Modules\Feeder\Tests\Fixtures\FakeEntity;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    app()->tag([FakeEntity::class], FeederEntity::TAG);
    FakeEntity::$rows = [];
});

/** Simulated Neo Feeder: GetToken, InsertFake (fails for "Tolak"), UpdateFake, GetProfilPT. */
function fakeFeeder(): void
{
    Http::fake(['feeder.test:3003/ws/live2.php' => function (Request $request) {
        $act = $request['act'];
        if ($act === 'GetToken') {
            return Http::response(['error_code' => 0, 'error_desc' => '', 'data' => ['token' => 'tok-1']]);
        }
        if ($request['token'] !== 'tok-1') {
            return Http::response(['error_code' => 100, 'error_desc' => 'Invalid token', 'data' => []]);
        }

        return match ($act) {
            'GetProfilPT' => Http::response(['error_code' => 0, 'data' => [['nama_perguruan_tinggi' => 'Universitas Contoh']]]),
            'InsertFake' => ($request['record']['nama'] ?? '') === 'Tolak'
                ? Http::response(['error_code' => 1200, 'error_desc' => 'Data sudah ada', 'data' => []])
                : Http::response(['error_code' => 0, 'data' => ['id_fake' => 'f-'.$request['record']['nama']]]),
            'UpdateFake' => Http::response(['error_code' => 0, 'data' => ['id_fake' => $request['key']['id_fake']]]),
            default => Http::response(['error_code' => 999, 'error_desc' => 'Unknown act', 'data' => []]),
        };
    }]);
}

it('authenticates with a token, renews it once when rejected, and never sends or stores the password in plain form', function () {
    feederConfigure();
    fakeFeeder();
    expect(app(FeederClient::class)->test())->toBe('Universitas Contoh');
    expect(DB::table('dk_settings')->where('key', 'feeder.connection.password')->value('value'))->not->toContain('Rahasia-123');

    // A stale cached token is renewed transparently.
    cache()->put(FeederClient::TOKEN_CACHE, Crypt::encryptString('old'), 60);
    expect(app(FeederClient::class)->call('GetProfilPT'))->toHaveCount(1);
    Http::assertSent(fn (Request $r) => $r['act'] === 'GetToken' && $r['password'] === 'Rahasia-123'); // only to Feeder itself
    expect(cache()->get(FeederClient::TOKEN_CACHE))->not->toBe('tok-1'); // cached encrypted
});

it('reports connection problems without leaking credentials', function () {
    feederConfigure();
    Http::fake(['*' => Http::response(['error_code' => 103, 'error_desc' => 'Username atau password salah', 'data' => []])]);
    try {
        app(FeederClient::class)->test();
        $this->fail('expected an exception');
    } catch (FeederException $e) {
        expect($e->connection)->toBeTrue()->and($e->getMessage())->toContain('Username atau password salah')
            ->not->toContain('Rahasia-123')->not->toContain('pt-user');
    }
    settings()->set('feeder.connection.url', null);
    expect(fn () => app(FeederClient::class)->call('GetProfilPT'))->toThrow(FeederException::class, __('feeder::feeder.err.not_configured'));
});

it('syncs stage by stage on the queue with per-row status, skips unchanged rows and updates changed ones', function () {
    feederConfigure();
    fakeFeeder();
    FakeEntity::$rows = ['1' => 'Ani', '2' => '', '3' => 'Tolak'];

    $run = app(Sync::class)->start(['fake'], false, feederUser()); // sync queue in tests runs the job at once
    $run->refresh();
    expect($run->status)->toBe(Run::SELESAI)->and([$run->ok, $run->error, $run->skipped])->toBe([1, 2, 0]);
    expect(Log::query()->where('run_id', $run->id)->pluck('status', 'local_id')->all())->toEqual(['1' => 'ok', '2' => 'error', '3' => 'error'])
        ->and(Log::query()->where('local_id', '2')->value('message'))->toBe('name is required')
        ->and(Log::query()->where('local_id', '3')->value('message'))->toContain('Data sudah ada');
    expect(MapRecord::query()->where('local_id', '1')->first()->ids)->toBe(['id_fake' => 'f-Ani']);

    // Second run: 1 unchanged → skipped; 2 fixed → inserted; 1 changed later → update with its key.
    FakeEntity::$rows = ['1' => 'Ani', '2' => 'Budi'];
    $run2 = app(Sync::class)->start(['fake'], false, null)->refresh();
    expect([$run2->ok, $run2->error, $run2->skipped])->toBe([1, 0, 1]);
    FakeEntity::$rows = ['1' => 'Ani Lestari'];
    app(Sync::class)->start(['fake'], false, null);
    Http::assertSent(fn (Request $r) => $r['act'] === 'UpdateFake' && $r['key'] === ['id_fake' => 'f-Ani']);
});

it('runs a dry run without contacting Feeder or changing the ID map', function () {
    Http::fake();
    FakeEntity::$rows = ['1' => 'Ani', '2' => ''];
    $run = app(Sync::class)->start(['fake'], true, null)->refresh(); // works even before the connection is set up
    expect($run->status)->toBe(Run::SELESAI)->and([$run->ok, $run->error])->toBe([1, 1])
        ->and(Log::query()->where('local_id', '1')->value('status'))->toBe('dry')
        ->and(Log::query()->where('local_id', '1')->value('message'))->toBe('InsertFake')
        ->and(MapRecord::query()->count())->toBe(0);
    Http::assertNothingSent();
});

it('stops the run when Feeder cannot be reached', function () {
    feederConfigure();
    Http::fake(['*' => Http::response('Bad gateway', 502)]);
    FakeEntity::$rows = ['1' => 'Ani', '2' => 'Budi'];
    $run = app(Sync::class)->start(['fake'], false, null)->refresh();
    expect($run->status)->toBe(Run::GAGAL)->and($run->message)->toContain('502')->and(Log::query()->count())->toBe(1);
});

it('allows only users with the feeder permissions (admin by default)', function () {
    $admin = feederUser();
    $plain = feederUser([]);
    $this->actingAs($plain)->get(route('dk.feeder.admin.index'))->assertForbidden();
    Livewire::actingAs($plain)->test(FeederPage::class)->assertForbidden();
    $this->actingAs($admin)->get(route('dk.feeder.admin.index'))->assertOk()->assertSee(__('feeder::feeder.real_server_note'));
    FakeEntity::$rows = ['1' => 'Ani'];
    Livewire::actingAs($admin)->test(FeederPage::class)->set('dryRun', true)->call('start')->assertRedirect();
    $run = Run::query()->sole();
    $this->actingAs($admin)->get(route('dk.feeder.admin.run', $run->id))->assertOk()->assertSee('Row 1')->assertSee('Fake')->assertDontSee('>fake<', false);
    $this->actingAs($plain)->get(route('dk.feeder.admin.run', $run->id))->assertForbidden();
});
