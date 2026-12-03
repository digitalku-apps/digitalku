<?php

use App\Models\User;
use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Install\DemoSeeder;
use App\Siakad\Install\TahunAkademikStep;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Modules\Installer\Demo\Demo;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Installer\Steps\Context;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

uses(RefreshDatabase::class);

it('adds the academic-year step after the identity step and creates the first active term', function () {
    $keys = array_keys(app(InstallerRegistry::class)->steps());
    expect(array_search('siakad_akademik', $keys, true))->toBe(array_search('identity', $keys, true) + 1)
        ->and(app(InstallerRegistry::class)->seeders())->toContain(DemoSeeder::class);

    $step = new TahunAkademikStep;
    $context = new Context(Context::CLI);
    expect(Validator::make(['nama_pt' => 'U', 'tahun' => 1990, 'jenis' => 3], $step->rules($context))->errors()->keys())->toBe(['tahun', 'jenis']);
    $input = ['kode_pt' => '041001', 'nama_pt' => 'Universitas Contoh', 'singkatan' => 'UC', 'tahun' => 2026, 'jenis' => 'ganjil'];
    $step->handle($input, $context);
    $step->handle($input, $context); // re-running the step does not duplicate the term
    expect(Semester::active()?->kode)->toBe('20261')->and(Semester::query()->count())->toBe(1)
        ->and(setting('kampus.identity.kode_pt'))->toBe('041001')->and(setting('kampus.identity.nama'))->toBe('Universitas Contoh')
        ->and($context->pullMessages())->toContain(__('siakad::siakad.install.created', ['semester' => Semester::active()->name()]));
    expect($step->fromAnswers(['siakad_akademik' => $input]))->toBe($input);
});

it('installs a demo campus with linked demo accounts and removes it again', function () {
    app(PermissionRegistry::class)->sync();
    (new TahunAkademikStep)->handle(['nama_pt' => 'U', 'tahun' => 2026, 'jenis' => 'ganjil'], new Context(Context::CLI));
    $own = prodi('11111'); // data that existed before the demo stays

    $accounts = collect(app(Demo::class)->install())->keyBy('username');

    expect(Prodi::withoutDataScope()->where('kode', 'like', 'D%')->count())->toBe(4)
        ->and(MataKuliah::withoutDataScope()->count())->toBe(40)
        ->and(Dosen::withoutDataScope()->count())->toBe(10)
        ->and(Mahasiswa::withoutDataScope()->count())->toBe(200)
        ->and(Kelas::withoutDataScope()->count())->toBe(40)
        ->and(DB::table('sia_jadwal')->count())->toBe(40)
        ->and(Semester::query()->orderBy('kode')->pluck('kode')->all())->toBe(['20252', '20261'])
        ->and(Krs::withoutDataScope()->where('semester_id', Semester::active()->id)->pluck('status')->countBy()->all())->toEqual([Krs::DISETUJUI => 80, Krs::DIAJUKAN => 80])
        ->and(Tagihan::withoutDataScope()->count())->toBe(200)
        ->and(Tagihan::withoutDataScope()->where('status', Tagihan::LUNAS)->count())->toBe(120);

    // Last term is graded and published: the demo student has an IPK.
    $mhs = Mahasiswa::withoutDataScope()->where('nim', DemoSeeder::NIM)->firstOrFail();
    expect(app(Rekap::class)->ipk($mhs)['ipk'])->toBeGreaterThan(0.0)->and($mhs->kelurahan)->not->toBeNull();
    expect((float) Krs::withoutDataScope()->where('mahasiswa_id', $mhs->id)->where('semester_id', Semester::active()->id)->value('ips_lalu'))
        ->toBe(app(Rekap::class)->ipsSebelum($mhs, Semester::active()))->and($mhs->kurikulum_id)->not->toBeNull();

    // Demo accounts see their own data.
    $student = User::query()->where('username', 'demo-mahasiswa')->firstOrFail();
    $lecturer = User::query()->where('username', 'demo-dosen')->firstOrFail();
    expect($accounts->has('demo-mahasiswa'))->toBeTrue()->and($mhs->user_id)->toBe($student->id)
        ->and(Dosen::withoutDataScope()->where('nidn', DemoSeeder::DOSEN_NIDN)->value('user_id'))->toBe($lecturer->id)
        ->and(app(DataScopes::class)->assignments(User::query()->where('username', 'demo-kaprodi')->firstOrFail())['kaprodi'] ?? null)->toBe(['prodi' => [$mhs->prodi_id]]);
    foreach ([$student, $lecturer] as $u) {
        $u->forceFill(['password_change_required' => false])->save();
        $u->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');
    }
    $this->actingAs($student)->get(route('dk.siakad.admin.tagihan.saya'))->assertOk()->assertSee(Tagihan::withoutDataScope()->where('mahasiswa_id', $mhs->id)->value('nomor'));

    // The program head only sees their own program, its students and its options.
    $head = User::query()->where('username', 'demo-kaprodi')->firstOrFail();
    $this->actingAs($head);
    expect(array_keys(Prodi::options()))->toBe([$mhs->prodi_id])
        ->and(Mahasiswa::query()->count())->toBe(50)
        ->and(Mahasiswa::query()->where('prodi_id', '!=', $mhs->prodi_id)->exists())->toBeFalse()
        ->and(Krs::query()->where('prodi_id', '!=', $mhs->prodi_id)->exists())->toBeFalse();
    auth()->logout();

    // Remove: everything the demo created goes, the rest stays.
    expect(app(Demo::class)->remove())->toBeGreaterThan(2000);
    expect(Mahasiswa::withoutDataScope()->count())->toBe(0)->and(Prodi::withoutDataScope()->pluck('kode')->all())->toBe(['11111'])
        ->and(Semester::query()->pluck('kode')->all())->toBe(['20261'])->and(Krs::withoutDataScope()->count())->toBe(0)
        ->and(DB::table('sia_kelas_dosen')->count())->toBe(0)->and(DB::table('sia_kurikulum_mk')->count())->toBe(0)
        ->and($own->fresh())->not->toBeNull()->and(User::query()->where('username', 'like', 'demo-%')->count())->toBe(0);
});
