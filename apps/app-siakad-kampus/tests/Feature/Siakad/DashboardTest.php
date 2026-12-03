<?php

use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\KrsService;
use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Perkuliahan\Models\Jadwal;
use App\Siakad\Presensi\Models\Pertemuan;
use Digitalku\Core\Access\Scopes\DataScopes;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()->setLocale('id');
    $this->travelTo(now()->next('Monday')->setTime(7, 0));
});

it('shows staff the figures of their own scope only', function () {
    $semester = krsSemester();
    $p1 = prodi('55201');
    $p2 = prodi('57201');
    mahasiswa('2501', $p1->id);
    mahasiswa('2502', $p1->id);
    mahasiswa('2601', $p2->id);
    kelas(mk($p1, 'IF101'), $semester);

    $kaprodi = siakadUser('kaprodi');
    app(DataScopes::class)->set($kaprodi, 'kaprodi', ['prodi' => [$p1->id]]);

    $this->actingAs($kaprodi)->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee('data-siakad-widget="akademik"', false)
        ->assertSeeInOrder([__('siakad::siakad.dasbor.mahasiswa_aktif'), '2', __('siakad::siakad.dasbor.kelas_semester'), '1'])
        ->assertSee(__('siakad::siakad.dasbor.progress_nilai', ['done' => 0, 'all' => 1]))
        ->assertSee('data-siakad-per-angkatan', false)->assertSee(__('siakad::siakad.mahasiswa.status_list.aktif').' · 2')
        ->assertSee('data-siakad-widget="keuangan"', false) // academic staff may look at the money, not change it
        ->assertDontSee('data-siakad-widget="mahasiswa"', false);

    $this->actingAs(siakadUser('keuangan'))->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee('data-siakad-widget="keuangan"', false)->assertDontSee('data-siakad-widget="akademik"', false);
});

it('shows a student their study plan, outstanding bills and today\'s classes', function () {
    $semester = krsSemester();
    $p = prodi('55201');
    $mk = mk($p, 'IF101');
    $kelas = kelas($mk, $semester);
    Jadwal::create(['kelas_id' => $kelas->id, 'hari' => 1, 'jam_mulai' => '08:00', 'jam_selesai' => '09:40']);
    $m = mahasiswa('2501', $p->id);
    $user = akunUntuk($m);
    $krs = app(KrsService::class)->forMahasiswa($m->refresh(), $semester);
    $krs->detail()->create(['kelas_id' => $kelas->id, 'mata_kuliah_id' => $mk->id, 'sks' => 3]);
    Tagihan::withoutDataScope()->create(['mahasiswa_id' => $m->id, 'prodi_id' => $p->id, 'user_id' => $user->id, 'jenis' => 'ukt', 'subtotal' => 2500000, 'total' => 2500000]);

    $this->actingAs($user)->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee('data-siakad-widget="mahasiswa"', false)
        ->assertSee(__('siakad::siakad.krs.status_list.draf'))
        ->assertSee('Rp 2.500.000')
        ->assertSee('08:00')->assertSee($kelas->label())
        ->assertDontSee('data-siakad-widget="akademik"', false)
        ->assertDontSee('data-siakad-widget="mengajar"', false);
});

it('shows a lecturer their classes and today\'s schedule', function () {
    $semester = krsSemester();
    $p = prodi('55201');
    $kelas = kelas(mk($p, 'IF101'), $semester);
    $dosen = Dosen::create(['nidn' => '0011223344', 'nama' => 'Dosen A', 'prodi_id' => $p->id]);
    $kelas->dosen()->attach($dosen->id, ['rencana_pertemuan' => 16]);
    Jadwal::create(['kelas_id' => $kelas->id, 'hari' => 2, 'jam_mulai' => '10:00', 'jam_selesai' => '11:40']);
    Pertemuan::create(['kelas_id' => $kelas->id, 'ke' => 1, 'jenis' => 'kuliah', 'tanggal' => now()->toDateString(), 'topik' => 'Pengantar']);

    $this->actingAs(akunUntuk($dosen))->get(route('dk.admin.dashboard'))->assertOk()
        ->assertSee('data-siakad-widget="mengajar"', false)
        ->assertSee(__('siakad::siakad.dasbor.today_empty')) // the class is on Tuesday
        ->assertSee(__('siakad::siakad.dasbor.grades_unlocked', ['count' => 1]))
        ->assertSee(__('siakad::siakad.dasbor.attendance_missing', ['count' => 1]))
        ->assertDontSee('data-siakad-widget="mahasiswa"', false);
});
