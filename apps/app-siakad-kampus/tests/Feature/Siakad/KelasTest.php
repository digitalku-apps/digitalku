<?php

use App\Siakad\Akademik\Models\MataKuliah;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Ruang;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Livewire\KelasDetail;
use App\Siakad\Perkuliahan\Livewire\KelasForm;
use App\Siakad\Perkuliahan\Livewire\KelasTable;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function mk(Prodi $prodi, string $kode, int $sks = 3): MataKuliah
{
    return MataKuliah::create(['prodi_id' => $prodi->id, 'kode' => $kode, 'nama' => ['id' => 'MK '.$kode], 'sks_tatap_muka' => $sks]);
}

function semester(int $tahun = 2025, int $jenis = 1, bool $aktif = true): Semester
{
    $s = Semester::create(['tahun' => $tahun, 'jenis' => $jenis]);
    if ($aktif) {
        $s->activate();
    }

    return $s;
}

function kelas(MataKuliah $mk, Semester $semester, string $nama = 'A'): Kelas
{
    return Kelas::create(['semester_id' => $semester->id, 'mata_kuliah_id' => $mk->id, 'prodi_id' => $mk->prodi_id, 'nama' => $nama]);
}

it('creates a class and rejects duplicates in the same term', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    $mk = mk($prodi, 'IF101');
    $semester = semester();

    $this->actingAs($baak)->get(route('dk.siakad.admin.kelas'))->assertOk()->assertSee(__('siakad::siakad.kelas.copy'));

    $make = fn (string $nama) => Livewire::actingAs($baak)->test(KelasForm::class)
        ->set('data.semester_id', (string) $semester->id)->set('data.prodi_id', (string) $prodi->id)
        ->set('data.mata_kuliah_id', (string) $mk->id)->set('data.nama', $nama)->set('data.kuota', 40)->call('submit');

    $make('a')->assertHasNoErrors();
    $make('A')->assertHasErrors('data.nama');
    $make('B')->assertHasNoErrors();

    expect(Kelas::query()->orderBy('nama')->pluck('nama')->all())->toBe(['A', 'B'])
        ->and($mk->deletionBlocker())->not->toBeNull()
        ->and($semester->deletionBlocker())->not->toBeNull();

    $this->actingAs($baak)->get(route('dk.siakad.admin.kelas.show', Kelas::query()->first()))->assertOk()->assertSee(__('siakad::siakad.jadwal.add'));
});

it('detects room and lecturer clashes when scheduling', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    $semester = semester();
    $a = kelas(mk($prodi, 'IF101'), $semester);
    $b = kelas(mk($prodi, 'IF102'), $semester);
    $ruang = Ruang::create(['kode' => 'R101', 'nama' => 'Ruang 101', 'kapasitas' => 40]);
    $dosen = Dosen::create(['nama' => 'Budi', 'nidn' => '0401']);

    Livewire::actingAs($baak)->test(KelasDetail::class, ['kelasId' => $a->id])
        ->set('dosenId', (string) $dosen->id)->call('addDosen')->assertHasNoErrors()
        ->set('hari', '1')->set('jamMulai', '07:30')->set('jamSelesai', '09:10')->set('ruangId', (string) $ruang->id)
        ->call('addJadwal')->assertHasNoErrors();

    // Same room, overlapping time.
    Livewire::actingAs($baak)->test(KelasDetail::class, ['kelasId' => $b->id])
        ->set('hari', '1')->set('jamMulai', '08:00')->set('jamSelesai', '09:40')->set('ruangId', (string) $ruang->id)
        ->call('addJadwal')->assertHasErrors('jamMulai')->assertSet('clashes', fn ($c) => count($c) === 1);

    // Back-to-back is fine; another room at the same time is fine.
    Livewire::actingAs($baak)->test(KelasDetail::class, ['kelasId' => $b->id])
        ->set('hari', '1')->set('jamMulai', '09:10')->set('jamSelesai', '10:50')->set('ruangId', (string) $ruang->id)
        ->call('addJadwal')->assertHasNoErrors();
    $b2 = kelas(mk($prodi, 'IF103'), $semester);
    Livewire::actingAs($baak)->test(KelasDetail::class, ['kelasId' => $b2->id])
        ->set('hari', '1')->set('jamMulai', '07:30')->set('jamSelesai', '09:10')->call('addJadwal')->assertHasNoErrors();

    // The lecturer of class A cannot teach B2 at the same time.
    Livewire::actingAs($baak)->test(KelasDetail::class, ['kelasId' => $b2->id])
        ->set('dosenId', (string) $dosen->id)->call('addDosen')->assertHasErrors('dosenId');

    // Other term: no clash.
    $next = semester(2025, 2, false);
    $c = kelas(mk($prodi, 'IF104'), $next);
    expect(Jadwal::clashes($c, 1, '07:30', '09:10', $ruang->id))->toBe([])
        ->and($ruang->deletionBlocker())->not->toBeNull()
        ->and($dosen->deletionBlocker())->not->toBeNull();
});

it('copies classes from the same term of last year', function () {
    $baak = siakadUser('baak');
    $prodi = prodi('55201');
    $old = semester(2024, 1, false);
    $new = semester(2025, 1);
    $dosen = Dosen::create(['nama' => 'Budi', 'nidn' => '0401']);
    $kelas = kelas(mk($prodi, 'IF101'), $old);
    $kelas->dosen()->attach($dosen->id, ['rencana_pertemuan' => 14]);
    $kelas->jadwal()->create(['hari' => 2, 'jam_mulai' => '10:00:00', 'jam_selesai' => '11:40:00']);

    Livewire::actingAs($baak)->test(KelasTable::class)->assertSet('filters.semester_id', (string) $new->id)
        ->dispatch('siakad-kelas-copy')->assertDispatched('dk-toast');
    Livewire::actingAs($baak)->test(KelasTable::class)->dispatch('siakad-kelas-copy'); // second run skips existing

    $copy = Kelas::query()->where('semester_id', $new->id)->sole();
    expect($copy->dosen->first()?->pivot?->rencana_pertemuan)->toBe(14)
        ->and($copy->jadwal->first()?->waktu())->toContain('10:00–11:40');
});

it('shows the weekly timetable and print view within the program scope', function () {
    $a = prodi('55201');
    $b = prodi('55202');
    $semester = semester();
    kelas(mk($a, 'IF101'), $semester)->jadwal()->create(['hari' => 3, 'jam_mulai' => '07:30:00', 'jam_selesai' => '09:10:00']);
    kelas(mk($b, 'SI101'), $semester)->jadwal()->create(['hari' => 3, 'jam_mulai' => '07:30:00', 'jam_selesai' => '09:10:00']);
    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$a->id]]);

    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.jadwal'))->assertOk()->assertSee('IF101')->assertDontSee('SI101');
    $this->actingAs($kaprodi)->get(route('dk.siakad.admin.jadwal.cetak', ['semester' => $semester->id]))->assertOk()->assertSee('IF101')->assertDontSee('SI101');
    expect($kaprodi->can('siakad.kelas.create'))->toBeTrue();

    $mhs = siakadUser('mahasiswa');
    $this->actingAs($mhs)->get(route('dk.siakad.admin.jadwal'))->assertForbidden();
});
