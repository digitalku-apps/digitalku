<?php

declare(strict_types=1);

namespace App\Siakad\Presensi;

use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Presensi\Models\Pertemuan;
use App\Siakad\Presensi\Models\Presensi;
use Digitalku\Modules\Attendance\Contracts\AttendanceSource;
use Digitalku\Modules\Attendance\Contracts\ClosesAttendance;
use Digitalku\Modules\Attendance\Contracts\DescribesParticipants;
use Digitalku\Modules\Attendance\Models\AttendanceSession;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Self check-in (module-attendance) for one class meeting: the lecturer opens a code/QR,
 * enrolled students mark themselves present; when the session closes, students still
 * "present" by default who did not check in become absent (izin/sakit and notes are kept).
 */
class PertemuanSource implements AttendanceSource, ClosesAttendance, DescribesParticipants
{
    public function __construct(private readonly Akses $akses, private readonly Kehadiran $kehadiran) {}

    public function canHost(Authenticatable $user, string $subjectId): bool
    {
        $p = $this->pertemuan($subjectId);

        return $p?->kelas !== null && $user instanceof Model && $this->akses->canEdit($user, $p->kelas);
    }

    public function label(string $subjectId): string
    {
        $p = $this->pertemuan($subjectId);

        return $p?->kelas !== null ? $p->kelas->label().' · '.__('siakad::siakad.presensi.ke_n', ['n' => $p->ke]) : '';
    }

    public function canCheckIn(Authenticatable $user, string $subjectId): bool|string
    {
        $p = $this->pertemuan($subjectId);
        $m = $this->mahasiswa($user);
        if ($p?->kelas === null || $m === null || ! $this->kehadiran->isPeserta($p->kelas, $m->id)) {
            return false;
        }

        return $m->status === 'aktif' ? true : __('siakad::siakad.presensi.self_inactive');
    }

    public function checkIn(Authenticatable $user, string $subjectId, AttendanceSession $session): void
    {
        $m = $this->mahasiswa($user);
        if ($m === null) {
            return;
        }
        Presensi::query()->updateOrCreate(['pertemuan_id' => (int) $subjectId, 'mahasiswa_id' => $m->id],
            ['status' => 'hadir', 'keterangan' => __('siakad::siakad.presensi.self_note')]);
    }

    public function expectedCount(string $subjectId): ?int
    {
        $p = $this->pertemuan($subjectId);

        return $p?->kelas !== null ? $this->kehadiran->peserta($p->kelas)->count() : null;
    }

    public function onClose(AttendanceSession $session): void
    {
        $p = $this->pertemuan((string) $session->subject_id);
        if ($p?->kelas === null) {
            return;
        }
        $hadir = Mahasiswa::withoutDataScope()->whereIn('user_id', $session->checkins()->pluck('user_id'))->pluck('id')->all();
        foreach ($this->kehadiran->peserta($p->kelas) as $m) {
            if (in_array($m->id, $hadir, true)) {
                continue;
            }
            $row = Presensi::query()->firstOrNew(['pertemuan_id' => $p->id, 'mahasiswa_id' => $m->id]);
            if (! $row->exists || ($row->status === 'hadir' && ($row->keterangan === null || $row->keterangan === ''))) {
                $row->forceFill(['status' => 'alpa', 'keterangan' => null])->save();
            }
        }
    }

    public function participantLabel(Authenticatable $user, string $subjectId): string
    {
        $m = $this->mahasiswa($user);

        return $m !== null ? $m->nim.' · '.$m->nama : '';
    }

    private function pertemuan(string $id): ?Pertemuan
    {
        return Pertemuan::withoutGlobalScopes()->with(['kelas' => fn ($q) => $q->withoutGlobalScopes()])->find((int) $id);
    }

    private function mahasiswa(Authenticatable $user): ?Mahasiswa
    {
        return Mahasiswa::withoutDataScope()->where('user_id', $user->getAuthIdentifier())->first();
    }
}
