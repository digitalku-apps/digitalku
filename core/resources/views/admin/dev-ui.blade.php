<x-dk::layouts.admin title="UI Kit" :breadcrumbs="['Dev' => null, 'UI Kit' => null]" description="Semua komponen dk:: — cek juga dark mode dan RTL (?locale=ar).">
    <x-slot:actions>
        <x-dk::button variant="outline" icon="moon" @click="$store.dkTheme.toggle()">Dark mode</x-dk::button>
        <x-dk::button icon="panel-right-open" @click="dk.drawer.open('demo')">Buka drawer</x-dk::button>
    </x-slot:actions>

    <div class="grid gap-6">
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-dk::stat-card label="Mahasiswa aktif" value="4.218" :trend="12.5" trend-label="dibanding semester lalu" icon="users" />
            <x-dk::stat-card label="Dosen" value="186" :trend="2" icon="graduation-cap" variant="info" />
            <x-dk::stat-card label="Tagihan belum lunas" value="312" :trend="-8.1" icon="receipt" variant="warning" />
            <x-dk::stat-card label="KRS menunggu" value="57" icon="clipboard-list" variant="danger" />
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <x-dk::card title="Pendaftar per bulan" class="lg:col-span-2">
                <x-dk::chart type="line" :labels="['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun']"
                             :series="[['name' => '2026', 'data' => [120, 180, 150, 260, 310, 280], 'fill' => true], ['name' => '2025', 'data' => [90, 140, 160, 190, 240, 230]]]" />
            </x-dk::card>
            <x-dk::card title="Mahasiswa per fakultas">
                <x-dk::chart type="doughnut" :labels="['Teknik', 'Ekonomi', 'Hukum', 'FKIP']" :series="[['name' => 'Mahasiswa', 'data' => [1240, 980, 620, 1378]]]" />
            </x-dk::card>
        </div>

        <section class="space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-semibold">Table builder &amp; form builder</h2>
                <x-dk::button size="sm" icon="plus" @click="dk.drawer.open('demo-form')">Form di drawer</x-dk::button>
            </div>
            <livewire:dk-demo-table />
        </section>

        <x-dk::card title="Tombol" description="Varian dan ukuran">
            <div class="flex flex-wrap items-center gap-2">
                <x-dk::button>Primary</x-dk::button>
                <x-dk::button variant="secondary">Secondary</x-dk::button>
                <x-dk::button variant="outline" icon="plus">Outline</x-dk::button>
                <x-dk::button variant="ghost">Ghost</x-dk::button>
                <x-dk::button variant="danger" icon="trash-2">Danger</x-dk::button>
                <x-dk::button variant="link">Link</x-dk::button>
                <x-dk::button size="sm">Kecil</x-dk::button>
                <x-dk::button size="lg" icon-trailing="arrow-right">Besar</x-dk::button>
                <x-dk::button disabled>Disabled</x-dk::button>
            </div>
        </x-dk::card>

        <div class="grid gap-6 lg:grid-cols-2">
            <x-dk::card title="Badge, avatar, tooltip">
                <div class="flex flex-wrap items-center gap-2">
                    <x-dk::badge>Gray</x-dk::badge>
                    <x-dk::badge variant="primary">Primary</x-dk::badge>
                    <x-dk::badge variant="success" dot>Aktif</x-dk::badge>
                    <x-dk::badge variant="warning" dot>Menunggu</x-dk::badge>
                    <x-dk::badge variant="danger">Ditolak</x-dk::badge>
                    <x-dk::badge variant="info">Info</x-dk::badge>
                </div>
                <div class="mt-4 flex items-center gap-3">
                    <x-dk::avatar name="Siti Aminah" size="sm" />
                    <x-dk::avatar name="Budi Santoso" />
                    <x-dk::avatar name="Rina" size="lg" />
                    <x-dk::tooltip text="Ini tooltip"><x-dk::button variant="outline" size="sm">Arahkan ke sini</x-dk::button></x-dk::tooltip>
                </div>
            </x-dk::card>

            <x-dk::card title="Dropdown & konfirmasi">
                <div class="flex flex-wrap gap-2">
                    <x-dk::dropdown>
                        <x-slot:trigger><x-dk::button variant="outline" icon-trailing="chevron-down">Aksi</x-dk::button></x-slot:trigger>
                        <x-dk::dropdown.item icon="pencil">Edit</x-dk::dropdown.item>
                        <x-dk::dropdown.item icon="copy">Duplikat</x-dk::dropdown.item>
                        <x-dk::dropdown.item icon="trash-2" danger>Hapus</x-dk::dropdown.item>
                    </x-dk::dropdown>
                    <x-dk::button variant="danger" @click="dk.confirm({ title: 'Hapus data?', message: 'Data yang dihapus tidak bisa dikembalikan.', confirmText: 'Hapus', danger: true }).then(ok => ok && dk.toast('Data dihapus', 'success'))">Hapus</x-dk::button>
                    <x-dk::button variant="secondary" @click="dk.toast('Tersimpan', 'success')">Toast sukses</x-dk::button>
                    <x-dk::button variant="secondary" @click="dk.toast('Gagal menyimpan', 'danger')">Toast gagal</x-dk::button>
                </div>
            </x-dk::card>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-dk::alert variant="info" title="Informasi">Semester genap dimulai 2 Februari.</x-dk::alert>
            <x-dk::alert variant="success" dismissible>Data berhasil disimpan.</x-dk::alert>
            <x-dk::alert variant="warning" title="Perhatian">2FA Anda belum aktif.</x-dk::alert>
            <x-dk::alert variant="danger">Koneksi ke Feeder gagal.</x-dk::alert>
        </div>

        <x-dk::card title="Form">
            <div class="grid gap-5 md:grid-cols-2">
                <x-dk::input name="name" label="Nama lengkap" placeholder="Nama sesuai KTP" required />
                <x-dk::input name="email" type="email" label="Email" help="Untuk reset password dan kode 2FA." />
                <x-dk::select name="prodi" label="Program studi" placeholder="Pilih prodi" :options="['ti' => 'Teknik Informatika', 'si' => 'Sistem Informasi']" />
                <x-dk::input name="nim" label="NIM" disabled value="2026010001" />
                <x-dk::textarea name="alamat" label="Alamat" class="md:col-span-2" />
                <div class="space-y-3">
                    <x-dk::checkbox name="agree" label="Saya setuju" description="Dengan ketentuan penggunaan." />
                    <x-dk::radio name="gender" value="l" label="Laki-laki" />
                    <x-dk::radio name="gender" value="p" label="Perempuan" />
                </div>
                <div class="space-y-4">
                    <x-dk::toggle name="active" label="Akun aktif" description="Akun nonaktif tidak bisa login." checked />
                    <x-dk::toggle name="notify" label="Kirim notifikasi email" />
                </div>
            </div>
            <x-slot:footer>
                <x-dk::button variant="outline">Batal</x-dk::button>
                <x-dk::button>Simpan</x-dk::button>
            </x-slot:footer>
        </x-dk::card>

        <x-dk::card title="Tabs, skeleton, empty state">
            <x-dk::tabs :tabs="['a' => 'Biodata', 'b' => 'Akademik', 'c' => 'Keuangan']">
                <x-dk::tabs.panel name="a"><x-dk::skeleton :lines="4" /></x-dk::tabs.panel>
                <x-dk::tabs.panel name="b"><x-dk::empty-state title="Belum ada KRS" description="KRS semester ini belum diisi."><x-dk::button size="sm" icon="plus">Isi KRS</x-dk::button></x-dk::empty-state></x-dk::tabs.panel>
                <x-dk::tabs.panel name="c"><p class="text-sm">Lunas.</p></x-dk::tabs.panel>
            </x-dk::tabs>
        </x-dk::card>
    </div>

    <x-slot:drawers>
        <livewire:dk-demo-form />
        <x-dk::drawer name="demo" title="Edit mahasiswa" description="Ubah data lalu coba tutup tanpa simpan.">
            <div class="space-y-4">
                <x-dk::input name="d_name" label="Nama" value="Siti Aminah" />
                <x-dk::select name="d_prodi" label="Prodi" :options="['ti' => 'Teknik Informatika']" />
                <x-dk::button variant="outline" @click="dk.drawer.open('demo-2')">Buka drawer bertumpuk</x-dk::button>
            </div>
            <x-slot:footer>
                <x-dk::button variant="outline" @click="close()">Batal</x-dk::button>
                <x-dk::button @click="dirty = false; dk.drawer.close('demo'); dk.toast('Tersimpan')">Simpan</x-dk::button>
            </x-slot:footer>
        </x-dk::drawer>
        <x-dk::drawer name="demo-2" title="Drawer kedua" size="sm">
            <p class="text-sm">Drawer di atas drawer. Tekan Esc untuk menutup yang paling atas.</p>
        </x-dk::drawer>
    </x-slot:drawers>
</x-dk::layouts.admin>
