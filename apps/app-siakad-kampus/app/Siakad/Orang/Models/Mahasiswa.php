<?php

declare(strict_types=1);

namespace App\Siakad\Orang\Models;

use App\Siakad\Akademik\Models\Kurikulum;
use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Support\BlocksDeletion;
use App\Siakad\Tracer\Models\Tracer;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $nim
 * @property string $nama
 * @property int $prodi_id
 * @property int|null $kurikulum_id
 * @property int $angkatan
 * @property int|null $semester_masuk_id
 * @property int|null $dosen_wali_id
 * @property string $status
 * @property string|null $email
 * @property Carbon|null $tanggal_lahir
 * @property Carbon|null $tanggal_lulus
 * @property string $status_masuk
 * @property string|null $nik
 * @property string|null $nisn
 * @property string|null $tempat_lahir
 * @property string|null $jenis_kelamin
 * @property string|null $agama
 * @property string|null $kewarganegaraan
 * @property string|null $nama_ibu
 * @property string|null $telepon
 * @property string|null $id_jalur_masuk Feeder id_jalur_daftar
 * @property string|null $kelurahan
 * @property string|null $id_wilayah Feeder kecamatan id
 * @property string|null $nomor_sk_yudisium
 * @property Carbon|null $tanggal_sk_yudisium
 * @property string|null $nomor_ijazah
 * @property string|null $kelompok_ukt
 * @property string|null $potongan_jenis nominal | persen
 * @property string|null $potongan_nilai
 * @property string|null $potongan_keterangan
 */
class Mahasiswa extends Model implements BlocksDeletion
{
    use Auditable, HasDataScope;

    public const STATUS = ['aktif', 'cuti', 'non_aktif', 'lulus', 'mengundurkan_diri', 'dikeluarkan', 'wafat'];

    /** Statuses that keep the sign-in account active (graduates still see their transcript). */
    public const CAN_SIGN_IN = ['aktif', 'cuti', 'non_aktif', 'lulus'];

    public const KELAS_PROGRAM = ['reguler', 'karyawan'];

    public const AGAMA = ['islam', 'kristen', 'katolik', 'hindu', 'buddha', 'khonghucu', 'lainnya'];

    protected $table = 'sia_mahasiswa';

    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'aktif'];

    protected $guarded = ['id', 'user_id', 'status'];

    protected function casts(): array
    {
        return ['tanggal_lahir' => 'date', 'tanggal_lulus' => 'date', 'tanggal_sk_yudisium' => 'date', 'angkatan' => 'integer'];
    }

    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    /** @return BelongsTo<Prodi, $this> */
    public function prodi(): BelongsTo
    {
        return $this->belongsTo(Prodi::class);
    }

    /** @return BelongsTo<Kurikulum, $this> */
    public function kurikulum(): BelongsTo
    {
        return $this->belongsTo(Kurikulum::class);
    }

    /** @return BelongsTo<Semester, $this> */
    public function semesterMasuk(): BelongsTo
    {
        return $this->belongsTo(Semester::class, 'semester_masuk_id');
    }

    /** @return BelongsTo<Dosen, $this> */
    public function dosenWali(): BelongsTo
    {
        return $this->belongsTo(Dosen::class, 'dosen_wali_id')->withoutGlobalScopes();
    }

    /** @return BelongsTo<Model, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::model());
    }

    /** @return HasOne<Tracer, $this> */
    public function tracer(): HasOne
    {
        return $this->hasOne(Tracer::class)->withoutGlobalScopes();
    }

    /** @return HasMany<MahasiswaStatus, $this> */
    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(MahasiswaStatus::class)->latest('tanggal')->latest('id');
    }

    /**
     * Link the student's account; rows the student owns that were created
     * before the account existed (KRS, bills, payments, dispensations) follow,
     * so the "self" scope shows them.
     */
    public function tautkanAkun(int $userId): void
    {
        DB::transaction(function () use ($userId) {
            $this->forceFill(['user_id' => $userId])->saveQuietly();
            foreach (['sia_krs', 'sia_tagihan', 'sia_dispensasi'] as $table) {
                DB::table($table)->where('mahasiswa_id', $this->id)->whereNull('user_id')->update(['user_id' => $userId]);
            }
            DB::table('sia_pembayaran')->whereNull('user_id')
                ->whereIn('tagihan_id', DB::table('sia_tagihan')->where('mahasiswa_id', $this->id)->select('id'))->update(['user_id' => $userId]);
        });
    }

    /** Change status with history; the account follows (spec 20 §5). */
    public function changeStatus(string $status, ?string $keterangan = null, ?string $tanggal = null): void
    {
        DB::transaction(function () use ($status, $keterangan, $tanggal) {
            $this->riwayatStatus()->create([
                'dari' => $this->status, 'ke' => $status, 'semester_id' => Semester::active()?->id,
                'tanggal' => $tanggal ?? now()->toDateString(), 'keterangan' => $keterangan, 'user_id' => auth()->id(),
            ]);
            $this->forceFill(['status' => $status, 'tanggal_lulus' => $status === 'lulus' ? ($tanggal ?? now()->toDateString()) : $this->tanggal_lulus])->save();
            $this->user?->forceFill(['is_active' => in_array($status, self::CAN_SIGN_IN, true)])->save();
        });
    }

    public function deletionBlocker(): ?string
    {
        return Krs::withoutDataScope()->where('mahasiswa_id', $this->id)->whereHas('detail')->exists() ? __('siakad::siakad.mahasiswa.in_use') : null;
    }
}
