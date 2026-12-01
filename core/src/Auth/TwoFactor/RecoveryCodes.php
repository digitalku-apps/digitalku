<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\TwoFactor;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class RecoveryCodes
{
    public const COUNT = 8;

    /** @return list<string> */
    public function generate(): array
    {
        return array_map(
            fn () => Str::lower(Str::random(5).'-'.Str::random(5)),
            range(1, self::COUNT),
        );
    }

    /** Consume a code: true and removed from the user if it matched. */
    public function consume(Model $user, string $code): bool
    {
        $code = Str::lower(trim($code));
        /** @var list<string> $codes */
        $codes = (array) $user->getAttribute('two_factor_recovery_codes');

        foreach ($codes as $index => $candidate) {
            if (hash_equals($candidate, $code)) {
                unset($codes[$index]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }
}
