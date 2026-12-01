<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** Tells a user that an admin reset their 2FA or set their password. */
class AccountChangedByAdmin extends DkNotification
{
    /** @param  'two_factor_reset'|'password_set'  $change */
    public function __construct(public readonly string $change, public readonly string $admin) {}

    public function type(): string
    {
        return 'core.security.'.$this->change;
    }

    public function title(): string
    {
        return __('dk::notifications.account.'.$this->change.'_title');
    }

    public function lines(): array
    {
        return [__('dk::notifications.account.'.$this->change.'_body', ['admin' => $this->admin]), __('dk::notifications.account.not_expected')];
    }

    public function url(): ?string
    {
        return route('dk.admin.profile.security');
    }

    public function icon(): string
    {
        return $this->change === 'password_set' ? 'key-round' : 'shield-off';
    }

    public function level(): string
    {
        return 'warning';
    }
}
