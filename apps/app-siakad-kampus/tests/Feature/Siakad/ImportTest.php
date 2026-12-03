<?php

use App\Models\User;
use App\Siakad\Orang\Livewire\MahasiswaTable;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Modules\ImportExport\Files\Spreadsheet;
use Digitalku\Modules\ImportExport\Import\ImporterRegistry;
use Digitalku\Modules\ImportExport\ImportManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(fn () => app()->setLocale('id'));

/** @param  list<list<string>>  $rows */
function importCsv(User $user, string $importer, array $rows, string $mode = 'create'): array
{
    $csv = implode("\n", array_map(fn (array $r) => implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $r)), $rows));
    $manager = app(ImportManager::class);
    $record = $manager->store(UploadedFile::fake()->createWithContent('data.csv', $csv), app(ImporterRegistry::class)->get($importer), $user->id);
    $preview = $manager->preview($record, $mode);
    $manager->start($record, $mode);

    return ['preview' => $preview, 'record' => $record->refresh()];
}

it('imports students with accounts, matching programs by code or name and refusing bad rows', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    $p = prodi('55201');
    $wali = Dosen::create(['nidn' => '0011223344', 'nama' => 'Wali', 'prodi_id' => $p->id]);
    mahasiswa('2501', $p->id);

    $this->get(route('dk.siakad.admin.mahasiswa'))->assertOk()->assertSee(route('dk.import-export.admin.import', 'siakad.mahasiswa'), false)
        ->assertSee(e(route('dk.import-export.admin.template', ['siakad.mahasiswa', 'format' => 'xlsx'])), false);

    $result = importCsv($baak, 'siakad.mahasiswa', [
        ['NIM', 'Nama', 'Prodi', 'Angkatan', 'Kelas program', 'Dosen wali', 'Jenis kelamin', 'Email', 'Kata sandi'],
        ['2502', 'Ani', '55201', '2025', 'Karyawan', '0011223344', 'p', 'ani@x.test', 'Rahasia#2026'],
        ['2503', 'Budi', 'S1 Prodi 55201', '2025', '', '', '', '', ''],
        ['2504', 'Cici', '99999', '2025', '', '', '', '', ''],
        ['2505', 'Dodi', '55201', '2025', 'malam', '', '', '', ''],
        ['2501', 'Lama', '55201', '2025', '', '', '', '', ''],
    ]);

    expect($result['preview']['counts'])->toBe(['create' => 2, 'update' => 0, 'skip' => 1, 'fail' => 2])
        ->and($result['preview']['rows'][2]['errors']['prodi'])->toContain('99999')
        ->and($result['preview']['rows'][3]['errors'])->toHaveKey('kelas_program')
        ->and([$result['record']->created, $result['record']->failed])->toBe([2, 2]);

    $ani = Mahasiswa::query()->where('nim', '2502')->firstOrFail();
    expect([$ani->kelas_program, $ani->jenis_kelamin, $ani->dosen_wali_id, $ani->status])->toBe(['karyawan', 'P', $wali->id, 'aktif'])
        ->and($ani->user->username)->toBe('2502')
        ->and($ani->user->hasRole('mahasiswa'))->toBeTrue()
        ->and($ani->user->password_change_required)->toBeTruthy()
        ->and(Hash::check('Rahasia#2026', $ani->user->password))->toBeTrue()
        ->and(Mahasiswa::query()->where('nim', '2503')->firstOrFail()->user)->not->toBeNull();
});

it('updates existing students only with the update permission and keeps other programs out of reach', function () {
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    $lama = mahasiswa('2501', $p1->id, ['telepon' => '0811']);

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$p1->id]]);
    expect(app(ImporterRegistry::class)->available())->not->toHaveKey('siakad.mahasiswa'); // kaprodi may not create students

    $baak = siakadUser('baak');
    app(DataScopes::class)->set($baak, 'baak', ['prodi' => [$p1->id]]);
    $this->actingAs($baak);
    $result = importCsv($baak, 'siakad.mahasiswa', [
        ['NIM', 'Nama', 'Prodi', 'Angkatan'],
        ['2501', 'Nama Baru', '55201', '2024'],
        ['2601', 'Luar', '57201', '2026'],
    ], 'upsert');

    expect($result['preview']['counts'])->toBe(['create' => 0, 'update' => 1, 'skip' => 0, 'fail' => 1])
        ->and($lama->refresh()->only(['nama', 'angkatan', 'telepon']))->toBe(['nama' => 'Nama Baru', 'angkatan' => 2024, 'telepon' => '0811'])
        ->and(Mahasiswa::withoutDataScope()->where('prodi_id', $p2->id)->exists())->toBeFalse();
});

it('imports lecturers by any national id and refuses rows without one or with a taken username', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    prodi('55201');
    siakadUser('user', ['username' => '0099887766']);

    $result = importCsv($baak, 'siakad.dosen', [
        ['NIDN', 'NIP', 'Nama', 'Gelar belakang', 'Homebase', 'Jabatan fungsional'],
        ['0011223344', '', 'Budi', 'M.Kom.', '55201', 'lektor kepala'],
        ['', '198001012005011001', 'Citra', '', '', ''],
        ['', '', 'Tanpa ID', '', '', ''],
        ['0099887766', '', 'Bentrok', '', '', ''],
    ]);

    expect($result['preview']['counts'])->toBe(['create' => 2, 'update' => 0, 'skip' => 0, 'fail' => 2])
        ->and($result['preview']['rows'][2]['errors'])->toHaveKey('nidn')
        ->and($result['preview']['rows'][3]['errors']['nidn'])->toContain('0099887766');

    $budi = Dosen::query()->where('nidn', '0011223344')->firstOrFail();
    expect([$budi->jabatan_fungsional, $budi->status, $budi->user->username])->toBe(['Lektor Kepala', 'aktif', '0011223344'])
        ->and($budi->user->hasRole('dosen'))->toBeTrue()
        ->and(Dosen::query()->where('nip', '198001012005011001')->firstOrFail()->user->username)->toBe('198001012005011001');
});

it('offers ready-to-fill templates with real program codes and the lists to choose from', function () {
    $baak = siakadUser('baak');
    $this->actingAs($baak);
    prodi('55201');
    Dosen::create(['nidn' => '0011223344', 'nama' => 'Wali Satu']);

    foreach (['siakad.mahasiswa' => 'NIM', 'siakad.dosen' => 'NIDN'] as $key => $first) {
        $importer = app(ImporterRegistry::class)->get($key);
        $path = app(ImportManager::class)->template($importer);
        $read = app(Spreadsheet::class)->read($path, 'xlsx');
        $headers = $read['headers'];
        $example = array_values(iterator_to_array($read['rows']))[0];
        unlink($path);

        expect($headers[0])->toBe($first)
            ->and($example[array_search(__('siakad::siakad.prodi.title'), $headers, true) ?: array_search(__('siakad::siakad.dosen.homebase'), $headers, true)])->toBe('55201')
            ->and(implode(' ', $importer->instructions()))->toContain('55201 = S1 Prodi 55201');

        $download = $this->get(route('dk.import-export.admin.template', [$key, 'format' => 'csv']))->assertOk()->assertDownload();
        @unlink($download->baseResponse->getFile()->getPathname()); // deleted after sending in a real request
    }
    expect(implode(' ', app(ImporterRegistry::class)->get('siakad.mahasiswa')->instructions()))->toContain('0011223344 = Wali Satu');
});

it('hands out new first passwords for the selected students as a one-time CSV', function () {
    $baak = siakadUser('baak');
    $p = prodi('55201');
    $ani = mahasiswa('2501', $p->id, ['nama' => 'Ani']);
    $user = akunUntuk($ani);
    $old = $user->password;
    $budi = mahasiswa('2502', $p->id, ['nama' => 'Budi']); // no account yet
    $keluar = mahasiswa('2503', $p->id, ['nama' => 'Keluar']);
    $keluar->forceFill(['status' => 'dikeluarkan'])->save();

    $response = Livewire\Livewire::actingAs($baak)->test(MahasiswaTable::class)
        ->set('selected', [(string) $ani->id, (string) $budi->id, (string) $keluar->id])->call('runBulkAction', 'credentials')->assertFileDownloaded();
    $csv = base64_decode((string) data_get($response->effects, 'download.content'));
    $line = collect(explode("\n", $csv))->first(fn ($l) => str_starts_with($l, '2501,'));
    [, $nama, $username, $password] = str_getcsv((string) $line, ',', '"', '');

    $user->refresh();
    expect([$nama, $username])->toBe(['Ani', '2501'])
        ->and($user->password)->not->toBe($old)
        ->and(Hash::check($password, $user->password))->toBeTrue()
        ->and($user->password_change_required)->toBeTruthy()
        ->and($budi->refresh()->user?->username)->toBe('2502')
        ->and($csv)->toContain(__('siakad::siakad.akun.note_created'))->toContain(__('siakad::siakad.akun.note_inactive'))
        ->and($keluar->refresh()->user_id)->toBeNull();

    Livewire\Livewire::actingAs(siakadUser('keuangan'))->test(MahasiswaTable::class)
        ->set('selected', [(string) $ani->id])->call('runBulkAction', 'credentials')->assertForbidden();
});
