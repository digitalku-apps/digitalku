<?php

declare(strict_types=1);

namespace Digitalku\Core\System;

use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Auth\Events\Login;
use Throwable;

/** The first Super Admin sign-in goes to Health to see what still needs work (cron, SMTP, backup). */
final class FirstLogin
{
    public const SETTING = 'system.onboarding.health_seen';

    public function handle(Login $event): void
    {
        try {
            $user = $event->user;
            if (! method_exists($user, 'hasRole') || ! $user->hasRole(PermissionRegistry::SUPER_ADMIN)
                || array_key_exists(self::SETTING, settings()->stored()) || ! app()->bound('session')) {
                return;
            }

            settings()->set(self::SETTING, true);
            session()->put('url.intended', route('dk.admin.health'));
        } catch (Throwable) {
            // never block a login
        }
    }
}
