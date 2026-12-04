<?php

use App\Models\User;
use App\Siakad\Orang\Models\Dosen;
use Digitalku\Core\Menu\MenuRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** @return array<string, list<string>> group key → item keys */
function siakadMenu(User $user): array
{
    $tree = [];
    foreach (app(MenuRegistry::class)->tree($user) as $group) {
        $tree[$group['key']] = array_map(fn (array $entry) => $entry['item']->key, $group['items']);
    }

    return $tree;
}

it('groups the sidebar and shows personal pages only to linked students and lecturers', function () {
    $admin = siakadUser('super-admin');
    $menu = siakadMenu($admin);

    expect(array_keys($menu))->toContain('main', 'akademik', 'siakad-master', 'keuangan', 'system')
        ->not->toContain('siakad-saya', 'siakad-mengajar')
        ->and($menu['akademik'])->toBe(['siakad-mahasiswa', 'siakad-pmb', 'siakad-dosen', 'siakad-kelas', 'siakad-jadwal', 'siakad-krs', 'siakad-pengumuman', 'siakad-edom-rekap', 'siakad-wisuda', 'siakad-alumni'])
        ->and($menu['siakad-master'])->toBe(['siakad-fakultas', 'siakad-prodi', 'siakad-semester', 'siakad-kurikulum', 'siakad-matakuliah', 'siakad-ruang', 'siakad-edom-pertanyaan', 'siakad-pmb-gelombang', 'siakad-wisuda-periode'])
        ->and($menu['keuangan'])->not->toContain('siakad-tagihan-saya');

    $p = prodi('55201');
    $student = siakadMenu(akunUntuk(mahasiswa('2501', $p->id)));
    expect($student['siakad-saya'])->toBe(['siakad-krs-saya', 'siakad-presensi-saya', 'attendance', 'siakad-khs', 'siakad-transkrip', 'siakad-tagihan-saya', 'siakad-edom-isi', 'siakad-wisuda-saya'])
        ->and($student)->not->toHaveKeys(['akademik', 'siakad-mengajar']);

    $lecturer = siakadMenu(akunUntuk(Dosen::create(['nidn' => '0011223344', 'nama' => 'Dosen A', 'prodi_id' => $p->id])));
    expect($lecturer['siakad-mengajar'])->toBe(['siakad-mengajar', 'siakad-perwalian', 'siakad-edom-saya'])
        ->and($lecturer)->not->toHaveKey('siakad-saya');
});
