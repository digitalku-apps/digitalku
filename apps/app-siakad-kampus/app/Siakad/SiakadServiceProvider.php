<?php

declare(strict_types=1);

namespace App\Siakad;

use App\Siakad\Akademik\Import\MataKuliahImporter;
use App\Siakad\Akademik\Livewire as Akademik;
use App\Siakad\Akademik\Models\Fakultas;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Skala;
use App\Siakad\Krs\Contracts\KrsRequirement;
use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Modules\Attendance\AttendanceRegistry;
use Digitalku\Modules\Feeder\Contracts\FeederEntity;
use Digitalku\Modules\Feeder\Contracts\FeederPeriods;
use Digitalku\Modules\ImportExport\Import\ImporterRegistry;
use Digitalku\Modules\Installer\Events\DemoAccountCreated;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Payment\PaymentRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

/**
 * Siakad Kampus domain (spec 20). Lives in the app, but plugs into core
 * like a module: views/lang under "siakad::", admin routes under
 * /admin/siakad (dk.siakad.admin.*), migrations in app/Siakad/database.
 */
class SiakadServiceProvider extends ModuleServiceProvider
{
    public const ROLES = ['baak', 'kaprodi', 'dosen', 'mahasiswa', 'keuangan'];

    public function name(): string
    {
        return 'siakad';
    }

    protected function moduleRoot(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();

        // NIK (student, mother) is personal data: masked in the audit log.
        $this->app['config']->set('dk.audit.sensitive', array_values(array_unique([...(array) config('dk.audit.sensitive', []), 'nik'])));
        $this->app->singleton(Orang\Akun::class);
        $this->app->singleton(Krs\Akses::class);
        $this->app->singleton(Presensi\Akses::class);
        $this->app->singleton(Nilai\Akses::class);
        $this->app->singleton(Keuangan\Akses::class);
        $this->app->singleton(Pengumuman\Penerima::class);
        $this->app->tag([Keuangan\KrsLunas::class], KrsRequirement::TAG);
        // Neo Feeder (module-feeder): what is sent, in order (spec 20 §14).
        $this->app->tag([Feeder\ProdiEntity::class, Feeder\MataKuliahEntity::class, Feeder\DosenEntity::class, Feeder\MahasiswaEntity::class,
            Feeder\KelasEntity::class, Feeder\DosenPengajarEntity::class, Feeder\PesertaKelasEntity::class, Feeder\NilaiEntity::class,
            Feeder\AktivitasKuliahEntity::class, Feeder\LulusKeluarEntity::class], FeederEntity::TAG);
        $this->app->bind(FeederPeriods::class, Feeder\Periods::class);
        // Extra KRS conditions (e.g. tuition paid, spec 20 §10) are tagged Krs\Contracts\KrsRequirement::TAG.
    }

    public function boot(): void
    {
        parent::boot();

        // Installer (module-installer): campus identity + first term step, demo campus, demo accounts linked to it (spec 20 §13).
        $this->callAfterResolving(InstallerRegistry::class, function (InstallerRegistry $installer) {
            $installer->add(new Install\TahunAkademikStep, after: 'identity')->demo(Install\DemoSeeder::class);
        });
        Event::listen(DemoAccountCreated::class, Install\DemoAkun::class);
        // Online payment of bills (module-payment, Midtrans); the button only shows while it is enabled.
        $this->callAfterResolving(PaymentRegistry::class, fn (PaymentRegistry $payments) => $payments
            ->payable(Keuangan\Online\TagihanPayable::TYPE, Keuangan\Online\TagihanPayable::class, 'siakad::siakad.keuangan.bill'));
        // Self check-in for class meetings (module-attendance); the menu item only for linked students.
        $this->callAfterResolving(AttendanceRegistry::class, fn (AttendanceRegistry $attendance) => $attendance
            ->source('siakad.pertemuan', Presensi\PertemuanSource::class)
            ->menu(group: 'siakad-saya', order: 25, when: static fn (object $user): bool => method_exists($user, 'getKey')
                && DB::table('sia_mahasiswa')->where('user_id', $user->getKey())->exists()));
        if ($this->app->runningInConsole()) {
            $this->commands([Pengumuman\Console\KirimCommand::class]);
        }
        // Scheduled announcements notify their audience once the publish time has come.
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('siakad:pengumuman-kirim')->everyFiveMinutes()->withoutOverlapping());
        // Import from Excel/CSV (module-import-export, spec 20 §3): people, and courses/classes/past grades for migration.
        $this->callAfterResolving(ImporterRegistry::class, function (ImporterRegistry $importers) {
            $importers->add(Orang\Import\DosenImporter::class, 'siakad.dosen')->add(Orang\Import\MahasiswaImporter::class, 'siakad.mahasiswa')
                ->add(MataKuliahImporter::class, 'siakad.matakuliah')->add(Perkuliahan\Import\KelasImporter::class, 'siakad.kelas')
                ->add(Nilai\Import\NilaiImporter::class, 'siakad.nilai');
        });

        foreach ([
            'fakultas-table' => Akademik\FakultasTable::class, 'fakultas-form' => Akademik\FakultasForm::class,
            'prodi-table' => Akademik\ProdiTable::class, 'prodi-form' => Akademik\ProdiForm::class,
            'semester-table' => Akademik\SemesterTable::class, 'semester-form' => Akademik\SemesterForm::class,
            'ruang-table' => Akademik\RuangTable::class, 'ruang-form' => Akademik\RuangForm::class,
            'matakuliah-table' => Akademik\MataKuliahTable::class, 'matakuliah-form' => Akademik\MataKuliahForm::class,
            'kurikulum-table' => Akademik\KurikulumTable::class, 'kurikulum-form' => Akademik\KurikulumForm::class,
            'kurikulum-isi' => Akademik\KurikulumIsi::class,
            'dosen-table' => Orang\Livewire\DosenTable::class, 'dosen-form' => Orang\Livewire\DosenForm::class,
            'mahasiswa-table' => Orang\Livewire\MahasiswaTable::class, 'mahasiswa-form' => Orang\Livewire\MahasiswaForm::class,
            'mahasiswa-status' => Orang\Livewire\MahasiswaStatusForm::class,
            'credentials' => Orang\Livewire\Credentials::class,
            'kelas-table' => Perkuliahan\Livewire\KelasTable::class, 'kelas-form' => Perkuliahan\Livewire\KelasForm::class,
            'kelas-detail' => Perkuliahan\Livewire\KelasDetail::class, 'jadwal-mingguan' => Perkuliahan\Livewire\JadwalMingguan::class,
            'presensi-kelas' => Presensi\Livewire\PresensiKelas::class,
            'nilai-kelas' => Nilai\Livewire\NilaiKelas::class,
            'tarif-table' => Keuangan\Livewire\TarifTable::class,
            'tarif-form' => Keuangan\Livewire\TarifForm::class,
            'dispensasi-table' => Keuangan\Livewire\DispensasiTable::class,
            'dispensasi-form' => Keuangan\Livewire\DispensasiForm::class,
            'tagihan-table' => Keuangan\Livewire\TagihanTable::class,
            'tagihan-manual' => Keuangan\Livewire\TagihanManual::class,
            'tagihan-massal' => Keuangan\Livewire\TagihanMassal::class,
            'tagihan-detail' => Keuangan\Livewire\TagihanDetail::class,
            'pembayaran-table' => Keuangan\Livewire\PembayaranTable::class,
            'penerimaan-table' => Keuangan\Livewire\PenerimaanTable::class,
            'ringkasan-penerimaan' => Keuangan\Livewire\RingkasanPenerimaan::class,
            'mahasiswa-keuangan' => Keuangan\Livewire\MahasiswaKeuanganForm::class,
            'pengumuman-table' => Pengumuman\Livewire\PengumumanTable::class, 'pengumuman-form' => Pengumuman\Livewire\PengumumanForm::class,
            'edom-isi' => Edom\Livewire\EdomIsi::class, 'edom-hasil' => Edom\Livewire\EdomHasil::class,
            'edom-pertanyaan-table' => Edom\Livewire\PertanyaanTable::class, 'edom-pertanyaan-form' => Edom\Livewire\PertanyaanForm::class,
            'pmb-pendaftar-table' => Pmb\Livewire\PendaftarTable::class, 'pmb-detail' => Pmb\Livewire\PendaftarDetail::class,
            'pmb-gelombang-table' => Pmb\Livewire\GelombangTable::class, 'pmb-gelombang-form' => Pmb\Livewire\GelombangForm::class,
            'wisuda-saya' => Wisuda\Livewire\WisudaSaya::class, 'wisuda-peserta-table' => Wisuda\Livewire\PesertaTable::class,
            'wisuda-keputusan' => Wisuda\Livewire\KeputusanForm::class, 'wisuda-ijazah' => Wisuda\Livewire\IjazahForm::class, 'wisuda-yudisium' => Wisuda\Livewire\YudisiumForm::class,
            'wisuda-periode-table' => Wisuda\Livewire\PeriodeTable::class, 'wisuda-periode-form' => Wisuda\Livewire\PeriodeForm::class,
            'tracer-isi' => Tracer\Livewire\TracerIsi::class, 'tracer-rekap' => Tracer\Livewire\TracerRekap::class,
            'tracer-alumni-table' => Tracer\Livewire\AlumniTable::class,
            'halaman-table' => Situs\Livewire\HalamanTable::class, 'halaman-form' => Situs\Livewire\HalamanForm::class,
            'krs-editor' => Krs\Livewire\KrsEditor::class, 'krs-table' => Krs\Livewire\KrsTable::class, 'perwalian' => Krs\Livewire\Perwalian::class,
        ] as $name => $class) {
            Livewire::component('siakad-'.$name, $class);
        }
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $crud = ['view', 'create', 'update', 'delete', 'export'];
        $l = fn (string $k) => "siakad::siakad.permissions.{$k}";

        $permissions->group('siakad', $l('group'))
            ->resource('fakultas', $crud, $l('fakultas'))
            ->resource('prodi', $crud, $l('prodi'))
            ->resource('semester', $crud, $l('semester'))
            ->resource('ruang', $crud, $l('ruang'))
            ->resource('matakuliah', $crud, $l('matakuliah'))
            ->resource('kurikulum', $crud, $l('kurikulum'))
            ->resource('dosen', $crud, $l('dosen'))
            ->resource('mahasiswa', $crud, $l('mahasiswa'))
            ->resource('kelas', $crud, $l('kelas'))
            ->resource('krs', ['view', 'update', 'approve', 'isi', 'export'], $l('krs'))
            ->resource('presensi', ['view', 'update', 'isi', 'self'], $l('presensi'))
            ->resource('nilai', ['view', 'update', 'isi', 'self'], $l('nilai'))
            ->resource('tarif', $crud, $l('tarif'))
            ->resource('tagihan', ['view', 'create', 'update', 'delete', 'verify', 'self', 'export'], $l('tagihan'))
            ->resource('dispensasi', $crud, $l('dispensasi'))
            ->resource('pengumuman', ['view', 'create', 'update', 'delete'], $l('pengumuman'))
            ->resource('halaman', ['view', 'create', 'update', 'delete'], $l('halaman'))
            ->resource('edom', ['view', 'create', 'update', 'delete', 'isi', 'hasil'], $l('edom'))
            ->resource('pmb', ['view', 'create', 'update', 'delete'], $l('pmb'))
            ->resource('wisuda', ['view', 'create', 'update', 'delete', 'daftar'], $l('wisuda'))
            ->resource('tracer', ['view', 'isi'], $l('tracer'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "siakad::siakad.roles.{$role}");
        }

        // Filling (isi) is for students, approving for advisors; staff change KRS with siakad.krs.update.
        $personal = ['siakad.krs.isi', 'siakad.krs.approve', 'siakad.presensi.isi', 'siakad.presensi.self', 'siakad.nilai.isi', 'siakad.nilai.self', 'siakad.tagihan.self', 'siakad.edom.isi', 'siakad.edom.hasil', 'siakad.wisuda.daftar', 'siakad.tracer.isi'];
        // Money is handled by the finance role (and admin); academic staff only look.
        $finance = ['siakad.tarif.create', 'siakad.tarif.update', 'siakad.tarif.delete', 'siakad.tagihan.create', 'siakad.tagihan.update',
            'siakad.tagihan.delete', 'siakad.tagihan.verify', 'siakad.dispensasi.create', 'siakad.dispensasi.update', 'siakad.dispensasi.delete'];
        $permissions->grant(PermissionRegistry::ADMIN, 'siakad.*', $personal)
            ->grant('baak', ['siakad.*', 'feeder.*', 'import-export.imports.create', 'attendance.sessions.host', 'attendance.sessions.settings'], [...$personal, ...$finance])
            ->grant('kaprodi', ['siakad.*.view', 'siakad.prodi.update', 'siakad.matakuliah.*', 'siakad.kurikulum.*', 'siakad.kelas.*', 'siakad.mahasiswa.update', 'siakad.pengumuman.*'], ['siakad.ruang.*', ...$personal, ...$finance])
            ->grant('dosen', ['siakad.krs.approve', 'siakad.presensi.isi', 'siakad.nilai.isi', 'siakad.edom.hasil', 'attendance.sessions.host'])
            ->grant('mahasiswa', ['siakad.krs.isi', 'siakad.presensi.self', 'siakad.nilai.self', 'siakad.tagihan.self', 'siakad.edom.isi', 'siakad.wisuda.daftar', 'siakad.tracer.isi', 'attendance.sessions.checkin'])
            ->grant('keuangan', ['siakad.prodi.view', 'siakad.semester.view', 'siakad.mahasiswa.view', 'siakad.tarif.*', 'siakad.tagihan.*', 'siakad.dispensasi.*', 'payment.transactions.view'], ['siakad.tagihan.self']);
    }

    public function widgets(WidgetRegistry $widgets): void
    {
        // Staff see their scope's figures; students and lecturers see their own day.
        $linked = static fn (string $table): \Closure => static fn (?Authorizable $user): bool => $user instanceof Model
            && DB::table($table)->where('user_id', $user->getKey())->exists();
        $widgets->widget('siakad.mahasiswa')->view('siakad::widgets.mahasiswa')->width(4)->order(4)->can($linked('sia_mahasiswa'));
        $widgets->widget('siakad.mengajar')->view('siakad::widgets.mengajar')->width(4)->order(4)->can($linked('sia_dosen'));
        $widgets->widget('siakad.akademik')->view('siakad::widgets.akademik')->width(4)->order(5)->can('siakad.kelas.view');
        $widgets->widget('siakad.pengumuman')->view('siakad::widgets.pengumuman')->width(2)->order(7)->can(static fn (?Authorizable $user): bool => $user !== null);
        $widgets->widget('siakad.keuangan')->view('siakad::widgets.keuangan')->width(2)->order(6)->can('siakad.tagihan.view');
    }

    public function scopes(ScopeRegistry $scopes): void
    {
        $scopes->type('fakultas', 'siakad::siakad.scopes.fakultas')
            ->options(fn () => Fakultas::options())
            ->expandsTo('prodi', fn (array $ids) => Prodi::withoutDataScope()->whereIn('fakultas_id', $ids)->pluck('id')->all());
        $scopes->type('prodi', 'siakad::siakad.scopes.prodi')
            ->options(fn () => Prodi::withoutDataScope()->orderBy('kode')->get()->mapWithKeys(fn (Prodi $p) => [$p->id => $p->label()])->all());

        $scopes->forRole('baak', ['fakultas', 'prodi'])
            ->forRole('kaprodi', ['prodi'])
            ->forRole('keuangan', ['fakultas', 'prodi'])
            ->forRole('dosen', [ScopeRegistry::SELF])
            ->forRole('mahasiswa', [ScopeRegistry::SELF]);
    }

    public function menus(MenuRegistry $menu): void
    {
        // Personal pages only for accounts linked to a student / lecturer record (not for every Super Admin).
        $linked = static function (string $table): \Closure {
            $cache = new \WeakMap;

            return static fn (object $user): bool => $cache[$user] ??= method_exists($user, 'getKey')
                && DB::table($table)->where('user_id', $user->getKey())->exists();
        };
        $student = $linked('sia_mahasiswa');
        $lecturer = $linked('sia_dosen');
        $graduates = new \WeakMap;
        $graduate = static fn (object $user): bool => $graduates[$user] ??= method_exists($user, 'getKey')
            && DB::table('sia_mahasiswa')->where('user_id', $user->getKey())->where('status', 'lulus')->exists();

        $menu->group('siakad-saya', 'siakad::siakad.menu.group_saya', 90)
            ->group('siakad-mengajar', 'siakad::siakad.menu.group_mengajar', 95)
            ->group('akademik', 'siakad::siakad.menu.group', 100)
            ->group('siakad-master', 'siakad::siakad.menu.master', 105)
            ->group('keuangan', 'siakad::siakad.menu.keuangan', 110)
            ->group('siakad-pelaporan', 'siakad::siakad.menu.pelaporan', 120)
            ->group('siakad-situs', 'siakad::siakad.menu.situs', 125);

        $items = [
            // key => [label, icon, route, permission, group, order, condition]
            'krs-saya' => ['krs_saya', 'clipboard-list', 'krs.saya', 'siakad.krs.isi', 'siakad-saya', 10, $student],
            'presensi-saya' => ['presensi_saya', 'calendar-check', 'presensi.saya', 'siakad.presensi.self', 'siakad-saya', 20, $student],
            'khs' => ['khs', 'file-text', 'khs', 'siakad.nilai.self', 'siakad-saya', 30, $student],
            'transkrip' => ['transkrip', 'scroll-text', 'transkrip', 'siakad.nilai.self', 'siakad-saya', 40, $student],
            'tagihan-saya' => ['tagihan_saya', 'wallet', 'tagihan.saya', 'siakad.tagihan.self', 'siakad-saya', 50, $student],
            'edom-isi' => ['edom_isi', 'message-square-heart', 'edom.isi', 'siakad.edom.isi', 'siakad-saya', 60, $student],
            'edom-saya' => ['edom_saya', 'chart-bar', 'edom.hasil', 'siakad.edom.hasil', 'siakad-mengajar', 30, $lecturer],
            'edom-rekap' => ['edom_rekap', 'chart-bar', 'edom.hasil', 'siakad.edom.view', 'akademik', 70, null],
            'edom-pertanyaan' => ['edom_pertanyaan', 'list-checks', 'edom.pertanyaan', 'siakad.edom.view', 'siakad-master', 70, null],
            'wisuda-saya' => ['wisuda_saya', 'graduation-cap', 'wisuda.saya', 'siakad.wisuda.daftar', 'siakad-saya', 70, $student],
            'wisuda' => ['wisuda', 'award', 'wisuda', 'siakad.wisuda.view', 'akademik', 75, null],
            'wisuda-periode' => ['wisuda_periode', 'calendar-range', 'wisuda.periode', 'siakad.wisuda.view', 'siakad-master', 90, null],
            'tracer-isi' => ['tracer_isi', 'route', 'tracer.isi', 'siakad.tracer.isi', 'siakad-saya', 80, $graduate],
            'alumni' => ['alumni', 'contact-round', 'tracer.alumni', 'siakad.tracer.view', 'akademik', 80, null],
            'mengajar' => ['mengajar', 'presentation', 'mengajar', 'siakad.presensi.isi', 'siakad-mengajar', 10, $lecturer],
            'perwalian' => ['perwalian', 'clipboard-check', 'perwalian', 'siakad.krs.approve', 'siakad-mengajar', 20, $lecturer],
            'pmb' => ['pmb', 'user-plus', 'pmb', 'siakad.pmb.view', 'akademik', 15, null],
            'pmb-gelombang' => ['pmb_gelombang', 'calendar-plus', 'pmb.gelombang', 'siakad.pmb.view', 'siakad-master', 80, null],
            'mahasiswa' => ['mahasiswa', 'users', 'mahasiswa', 'siakad.mahasiswa.view', 'akademik', 10, null],
            'dosen' => ['dosen', 'user-round-check', 'dosen', 'siakad.dosen.view', 'akademik', 20, null],
            'kelas' => ['kelas', 'presentation', 'kelas', 'siakad.kelas.view', 'akademik', 30, null],
            'jadwal' => ['jadwal', 'calendar-clock', 'jadwal', 'siakad.kelas.view', 'akademik', 40, null],
            'krs' => ['krs', 'clipboard-list', 'krs', 'siakad.krs.view', 'akademik', 50, null],
            'pengumuman' => ['pengumuman', 'megaphone', 'pengumuman', 'siakad.pengumuman.view', 'akademik', 60, null],
            'fakultas' => ['fakultas', 'building-2', 'fakultas', 'siakad.fakultas.view', 'siakad-master', 10, null],
            'prodi' => ['prodi', 'graduation-cap', 'prodi', 'siakad.prodi.view', 'siakad-master', 20, null],
            'semester' => ['semester', 'calendar-range', 'semester', 'siakad.semester.view', 'siakad-master', 30, null],
            'kurikulum' => ['kurikulum', 'list-tree', 'kurikulum', 'siakad.kurikulum.view', 'siakad-master', 40, null],
            'matakuliah' => ['matakuliah', 'book-open', 'matakuliah', 'siakad.matakuliah.view', 'siakad-master', 50, null],
            'ruang' => ['ruang', 'door-open', 'ruang', 'siakad.ruang.view', 'siakad-master', 60, null],
            'tagihan' => ['tagihan', 'receipt', 'keuangan.tagihan', 'siakad.tagihan.view', 'keuangan', 10, null],
            'pembayaran' => ['pembayaran', 'badge-check', 'keuangan.pembayaran', 'siakad.tagihan.verify', 'keuangan', 20, null],
            'laporan-penerimaan' => ['laporan_penerimaan', 'chart-column', 'keuangan.laporan', 'siakad.tagihan.view', 'keuangan', 25, null],
            'tarif' => ['tarif', 'tags', 'tarif', 'siakad.tarif.view', 'keuangan', 30, null],
            'dispensasi' => ['dispensasi', 'calendar-x', 'dispensasi', 'siakad.dispensasi.view', 'keuangan', 40, null],
            'halaman' => ['halaman', 'file-text', 'halaman', 'siakad.halaman.view', 'siakad-situs', 10, null],
        ];
        foreach ($items as $key => [$label, $icon, $route, $permission, $group, $order, $condition]) {
            $item = $menu->item('siakad-'.$key)->label("siakad::siakad.menu.{$label}")->icon($icon)
                ->route("dk.siakad.admin.{$route}")->can($permission)->group($group)->order($order);
            if ($condition !== null) {
                $item->when($condition);
            }
        }

        // PDDikti reporting (module-feeder) sits with the campus menus once every module has booted.
        $this->app->booted(function () use ($menu) {
            if ($menu->has('feeder')) {
                $menu->item('feeder')->group('siakad-pelaporan')->order(10);
            }
        });
    }

    public function notifications(NotificationRegistry $notifications): void
    {
        $notifications->type('siakad.krs.submitted', 'siakad::siakad.krs.notify.type_submitted')->group('akademik');
        $notifications->type('siakad.krs.decided', 'siakad::siakad.krs.notify.type_decided')->group('akademik');
        $notifications->type('siakad.pengumuman', 'siakad::siakad.pengumuman.notify_type')->group('akademik');
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "siakad::siakad.settings.{$k}";

        $settings->category('kampus', $l('label'))->icon('landmark')->order(15)->permission('siakad.prodi.update')
            ->card('identity', $l('identity.label'), function (Card $c) use ($l) {
                $c->description($l('identity.description'));
                $c->text('kode_pt')->label($l('identity.kode_pt'))->help($l('identity.kode_pt_help'))->rules('nullable|string|max:10');
                $c->text('nama')->label($l('identity.nama'))->rules('nullable|string|max:150');
                $c->text('singkatan')->label($l('identity.singkatan'))->rules('nullable|string|max:30');
                $c->keywords(['kampus', 'perguruan tinggi', 'pddikti', 'kode pt']);
            })
            ->card('kontak', $l('kontak.label'), function (Card $c) use ($l) {
                $c->description($l('kontak.description'));
                $c->textarea('jam')->label($l('kontak.jam'))->help($l('kontak.jam_help'))->translatable()->rules('nullable');
                $c->text('whatsapp')->label($l('kontak.whatsapp'))->help($l('kontak.whatsapp_help'))->rules(['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/']);
                $c->url('peta')->label($l('kontak.peta'))->help($l('kontak.peta_help'))->rules(['nullable', 'url:https', 'max:2000', 'regex:'.Situs\Publik::PETA_PATTERN]);
                $c->keywords(['kontak', 'contact', 'peta', 'map', 'whatsapp', 'jam layanan']);
            })
            ->card('ijazah', $l('ijazah.label'), function (Card $c) use ($l) {
                $c->description($l('ijazah.description'));
                $c->text('kota')->label($l('ijazah.kota'))->help($l('ijazah.kota_help'))->rules('nullable|string|max:60');
                foreach ([1, 2] as $n) {
                    $c->text("ttd{$n}_jabatan")->label($l("ijazah.ttd{$n}_jabatan"))->default($n === 1 ? 'Rektor' : '')->rules('nullable|string|max:80');
                    $c->text("ttd{$n}_nama")->label($l("ijazah.ttd{$n}_nama"))->rules('nullable|string|max:120');
                    $c->text("ttd{$n}_nip")->label($l("ijazah.ttd{$n}_nip"))->rules('nullable|string|max:40');
                }
                $c->keywords(['ijazah', 'diploma', 'rektor', 'dekan', 'tanda tangan']);
            });

        $settings->category('akademik', $l('akademik.label'))->icon('graduation-cap')->order(16)->permission('siakad.mahasiswa.update')
            ->card('mahasiswa', $l('akademik.mahasiswa.label'), function (Card $c) use ($l) {
                $c->text('nim_pattern')->label($l('akademik.mahasiswa.nim_pattern'))->help($l('akademik.mahasiswa.nim_pattern_help'))
                    ->rules(['nullable', 'string', 'max:100', new Support\ValidPattern]);
                $c->keywords(['nim', 'mahasiswa', 'format']);
            })
            ->card('perkuliahan', $l('akademik.perkuliahan.label'), function (Card $c) use ($l) {
                $c->number('pertemuan')->label($l('akademik.perkuliahan.pertemuan'))->help($l('akademik.perkuliahan.pertemuan_help'))
                    ->default(16)->rules('required|integer|min:1|max:32');
                $c->number('kehadiran_minimal')->label($l('akademik.perkuliahan.kehadiran_minimal'))->help($l('akademik.perkuliahan.kehadiran_minimal_help'))
                    ->default(75)->rules('required|integer|min:0|max:100');
                $c->keywords(['pertemuan', 'kuliah', 'presensi']);
            })
            ->card('nilai', $l('akademik.nilai.label'), function (Card $c) use ($l) {
                $c->textarea('skala')->label($l('akademik.nilai.skala'))->help($l('akademik.nilai.skala_help'))
                    ->default(Skala::DEFAULT)->rules(['required', 'string', 'max:500', new Support\ValidSkala]);
                $c->textarea('komponen')->label($l('akademik.nilai.komponen'))->help($l('akademik.nilai.komponen_help'))
                    ->default(Nilai\Penilaian::DEFAULT_KOMPONEN)->rules(['required', 'string', 'max:500', new Support\ValidKomponen]);
                $c->select('mengulang')->label($l('akademik.nilai.mengulang'))->help($l('akademik.nilai.mengulang_help'))
                    ->options(['terbaik' => $l('akademik.nilai.mengulang_terbaik'), 'terakhir' => $l('akademik.nilai.mengulang_terakhir')])
                    ->default('terbaik')->rules('required|in:terbaik,terakhir');
                $c->toggle('ipk_hanya_lulus')->label($l('akademik.nilai.ipk_hanya_lulus'))->help($l('akademik.nilai.ipk_hanya_lulus_help'))->default(false);
                $c->keywords(['nilai', 'skala', 'ipk', 'ips', 'khs', 'transkrip', 'bobot']);
            })
            ->card('wisuda', $l('akademik.wisuda.label'), function (Card $c) use ($l) {
                $c->description($l('akademik.wisuda.description'));
                $c->number('ipk_minimal')->label($l('akademik.wisuda.ipk_minimal'))->help($l('akademik.wisuda.ipk_minimal_help'))
                    ->default(2)->rules('required|numeric|min:0|max:4');
                $c->toggle('wajib_lunas')->label($l('akademik.wisuda.wajib_lunas'))->help($l('akademik.wisuda.wajib_lunas_help'))->default(true);
                $c->keywords(['wisuda', 'yudisium', 'kelulusan', 'graduation']);
            })
            ->card('edom', $l('akademik.edom.label'), function (Card $c) use ($l) {
                $c->description($l('akademik.edom.description'));
                $c->toggle('aktif')->label($l('akademik.edom.aktif'))->help($l('akademik.edom.aktif_help'))->default(false);
                $c->toggle('wajib_khs')->label($l('akademik.edom.wajib_khs'))->help($l('akademik.edom.wajib_khs_help'))->default(false);
                $c->number('minimal_responden')->label($l('akademik.edom.minimal_responden'))->help($l('akademik.edom.minimal_responden_help'))
                    ->default(3)->rules('required|integer|min:1|max:100');
                $c->keywords(['edom', 'kuesioner', 'evaluasi dosen', 'questionnaire']);
            })
            ->card('krs', $l('akademik.krs.label'), function (Card $c) use ($l) {
                $c->toggle('persetujuan_wali')->label($l('akademik.krs.persetujuan_wali'))->help($l('akademik.krs.persetujuan_wali_help'))->default(true);
                $c->toggle('syarat_lunas')->label($l('akademik.krs.syarat_lunas'))->help($l('akademik.krs.syarat_lunas_help'))->default(false);
                $c->textarea('batas_sks')->label($l('akademik.krs.batas_sks'))->help($l('akademik.krs.batas_sks_help'))
                    ->default(Krs\KrsService::DEFAULT_TIERS)->rules(['required', 'string', 'max:500', new Support\ValidTiers]);
                $c->number('sks_bawaan')->label($l('akademik.krs.sks_bawaan'))->help($l('akademik.krs.sks_bawaan_help'))
                    ->default(20)->rules('required|integer|min:1|max:30');
                $c->keywords(['krs', 'sks', 'ips', 'dosen wali', 'perwalian', 'lunas']);
            })
            ->card('keuangan', $l('akademik.keuangan.label'), function (Card $c) use ($l) {
                $c->textarea('rekening')->label($l('akademik.keuangan.rekening'))->help($l('akademik.keuangan.rekening_help'))->rules('nullable|string|max:1000');
                $c->number('jatuh_tempo_hari')->label($l('akademik.keuangan.jatuh_tempo_hari'))->help($l('akademik.keuangan.jatuh_tempo_hari_help'))
                    ->default(30)->rules('required|integer|min:1|max:365');
                $c->keywords(['ukt', 'spp', 'tagihan', 'rekening', 'pembayaran']);
            });
    }
}
