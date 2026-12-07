<?php

declare(strict_types=1);

namespace App\Desa\Support;

use App\Models\User;
use Illuminate\Support\Collection;

/** Small shared helpers for the public services: tracking codes, masked names, who gets staff notices. */
final class Kode
{
    /**
     * Public tracking code: 10 characters without look-alikes (0/O, 1/I).
     *
     * @param  callable(string): bool  $dipakai  whether a code is already taken
     */
    public static function baru(callable $dipakai): string
    {
        do {
            $kode = collect(range(1, 10))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while ($dipakai($kode));

        return $kode;
    }

    /** "Siti Aminah" → "Siti A*****" for public pages. */
    public static function namaSamar(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama)) ?: [];

        return implode(' ', array_map(fn ($k, $i) => $i === 0 ? $k : mb_substr($k, 0, 1).str_repeat('*', max(1, mb_strlen($k) - 1)), $kata, array_keys($kata)));
    }

    /** @return Collection<int, User> staff holding a permission */
    public static function pemegang(string $izin): Collection
    {
        return User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can($izin))->values();
    }
}
