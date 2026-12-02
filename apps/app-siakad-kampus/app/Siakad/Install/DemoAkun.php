<?php

declare(strict_types=1);

namespace App\Siakad\Install;

use App\Siakad\Orang\Models\Dosen;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\DataScopes;
use Digitalku\Core\Access\Scopes\ScopeRegistry;
use Digitalku\Modules\Installer\Events\DemoAccountCreated;
use Illuminate\Database\Eloquent\Model;

/**
 * Links the installer's demo accounts to the demo data so they see something:
 * dosen → the demo lecturer, mahasiswa → the demo student (scope "self"),
 * kaprodi / keuangan → the first demo program.
 */
class DemoAkun
{
    public function handle(DemoAccountCreated $event): void
    {
        $user = $event->user;
        $scopes = app(DataScopes::class);
        match ($event->role) {
            'dosen' => $this->link(Dosen::withoutDataScope()->where('nidn', DemoSeeder::DOSEN_NIDN)->first(), $user, 'dosen', $scopes),
            'mahasiswa' => $this->link(Mahasiswa::withoutDataScope()->where('nim', DemoSeeder::NIM)->first(), $user, 'mahasiswa', $scopes),
            'kaprodi', 'keuangan' => ($prodi = Mahasiswa::withoutDataScope()->where('nim', DemoSeeder::NIM)->value('prodi_id')) !== null
                ? $scopes->set($user, $event->role, ['prodi' => [(int) $prodi]]) : null,
            default => null,
        };
    }

    private function link(Dosen|Mahasiswa|null $orang, Model $user, string $role, DataScopes $scopes): void
    {
        if ($orang === null || $orang->user_id !== null) {
            return;
        }
        $orang instanceof Mahasiswa ? $orang->tautkanAkun((int) $user->getKey()) : $orang->forceFill(['user_id' => $user->getKey()])->saveQuietly();
        $scopes->set($user, $role, [ScopeRegistry::SELF => []]);
    }
}
