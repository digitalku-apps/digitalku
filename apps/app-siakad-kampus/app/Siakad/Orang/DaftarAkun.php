<?php

declare(strict_types=1);

namespace App\Siakad\Orang;

use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Hands out first passwords in bulk (e.g. after an import or for records
 * that have no account yet): creates missing accounts, sets new temporary
 * passwords, and returns them once as a CSV download — never stored in
 * plain text. Users must change them at first sign-in.
 */
class DaftarAkun
{
    public function __construct(private readonly Akun $akun) {}

    /** @param  Collection<int, Model>  $records  students or lecturers */
    public function unduh(Collection $records, string $kind): StreamedResponse
    {
        $rows = [];
        foreach ($records as $record) {
            if ($record instanceof Mahasiswa) {
                $rows[] = $this->baris($record, $record->nim, $record->nama, 'mahasiswa', in_array($record->status, Mahasiswa::CAN_SIGN_IN, true));
            } elseif ($record instanceof Dosen) {
                $rows[] = $this->baris($record, (string) $record->username(), $record->namaLengkap(), 'dosen', in_array($record->status, Dosen::CAN_SIGN_IN, true));
            }
        }

        $headers = [__('siakad::siakad.akun.col_id'), __('siakad::siakad.akun.col_name'), __('dk::auth.login.username'), __('siakad::siakad.akun.password'), __('siakad::siakad.akun.col_note')];
        $login = route('dk.login');

        return response()->streamDownload(function () use ($headers, $rows, $login) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names correctly
            fputcsv($out, [__('siakad::siakad.akun.csv_note', ['url' => $login])], ',', '"', '');
            fputcsv($out, $headers, ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, $row, ',', '"', '');
            }
            fclose($out);
        }, 'akun-'.$kind.'-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /** @return list<string> id, name, username, password, note */
    private function baris(Mahasiswa|Dosen $record, string $id, string $name, string $role, bool $active): array
    {
        $user = $record->user;
        if (! $active) {
            return [$id, $name, (string) $user?->getAttribute('username'), '', __('siakad::siakad.akun.note_inactive')];
        }
        if ($user === null) {
            try {
                $result = $this->akun->sync(null, $id, $name, $record->email, $role, true, 'id');
            } catch (ValidationException $e) {
                return [$id, $name, '', '', (string) collect($e->errors())->flatten()->first()];
            }
            $record instanceof Mahasiswa ? $record->tautkanAkun((int) $result['user']->getKey()) : $record->forceFill(['user_id' => $result['user']->getKey()])->saveQuietly();

            return [$id, $name, (string) $result['user']->getAttribute('username'), (string) $result['password'], __('siakad::siakad.akun.note_created')];
        }

        return [$id, $name, (string) $user->getAttribute('username'), $this->akun->resetPassword($user), ''];
    }
}
