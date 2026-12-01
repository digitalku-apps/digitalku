<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Illuminate\Validation\Rules\Password;

/** Password rule built from Settings → Security → Password. */
final class PasswordRules
{
    public static function make(): Password
    {
        $rule = Password::min((int) setting('security.password.min_length', 8));

        if (setting('security.password.require_uppercase', true)) {
            $rule->mixedCase();
        }
        if (setting('security.password.require_number', true)) {
            $rule->numbers();
        }
        if (setting('security.password.require_symbol', false)) {
            $rule->symbols();
        }
        if (setting('security.password.reject_breached', false)) {
            $rule->uncompromised();
        }

        return $rule;
    }
}
