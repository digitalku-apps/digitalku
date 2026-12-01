<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Digitalku\Core\Http\Controllers\Auth\ConfirmPasswordController;

/** Recent password confirmation (15 minutes), for Livewire actions. */
final class PasswordConfirmation
{
    public static function isRecent(): bool
    {
        $at = (int) session('auth.password_confirmed_at', 0);

        return now()->getTimestamp() - $at <= ConfirmPasswordController::TIMEOUT;
    }

    /** Remember where to come back to and return the confirm URL. */
    public static function redirectUrl(string $returnTo): string
    {
        session()->put('url.intended', $returnTo);

        return route('dk.password.confirm');
    }
}
