<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Audit\Audit;
use Illuminate\Support\Carbon;

/**
 * Add to the application's User model together with HasAccess (roles).
 *
 * @property string|null $username
 * @property string|null $email
 * @property Carbon|null $email_verified_at
 * @property 'totp'|'email'|null $two_factor_method
 * @property string|null $two_factor_secret
 * @property list<string>|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property bool $is_active
 * @property bool $password_change_required
 */
trait HasTwoFactor
{
    /** Provided by HasAccess (spatie/laravel-permission). */
    abstract public function hasAnyRole(...$roles): bool;

    public function initializeHasTwoFactor(): void
    {
        $this->mergeCasts([
            'email_verified_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
            'password_change_required' => 'boolean',
            'last_login_at' => 'datetime',
        ]);

        $this->makeHidden(['two_factor_secret', 'two_factor_recovery_codes']);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_method !== null && $this->two_factor_confirmed_at !== null;
    }

    /** Whether one of the user's roles must use 2FA (Settings → Security). */
    public function requiresTwoFactor(): bool
    {
        $roles = (array) setting('security.two_factor.required_roles', []);
        $roles[] = PermissionRegistry::SUPER_ADMIN; // cannot be turned off

        return $this->hasAnyRole(array_values(array_unique($roles)));
    }

    public function isActive(): bool
    {
        return $this->is_active !== false;
    }

    public function hasVerifiedEmail(): bool
    {
        return $this->email !== null && $this->email_verified_at !== null;
    }

    /** @param  list<string>  $recoveryCodes */
    public function enableTwoFactor(string $method, array $recoveryCodes, ?string $secret = null): void
    {
        $this->forceFill([
            'two_factor_method' => $method,
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        Audit::record('auth.2fa_enabled', subject: $this, properties: ['method' => $method]);
    }

    public function resetTwoFactor(): void
    {
        $this->forceFill([
            'two_factor_method' => null,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        Audit::record('auth.2fa_reset', subject: $this);
    }
}
