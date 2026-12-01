<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Digitalku\Core\Modules\Events\ModuleDisabled;
use Digitalku\Core\Modules\Events\ModuleEnabled;
use Digitalku\Core\Modules\Events\ModuleUninstalled;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Events\Dispatcher;

/** Framework / package events written to the audit log. */
class AuditSubscriber
{
    public function onLogin(Login $event): void
    {
        if ($event->user instanceof Model) {
            Audit::record('auth.login', subject: $event->user, causer: $event->user);
        }
    }

    public function onLogout(Logout $event): void
    {
        if ($event->user instanceof Model) {
            Audit::record('auth.logout', subject: $event->user, causer: $event->user);
        }
    }

    public function onPasswordReset(PasswordReset $event): void
    {
        if ($event->user instanceof Model) {
            Audit::record('auth.password_reset', subject: $event->user, causer: $event->user);
        }
    }

    public function onModuleEnabled(ModuleEnabled $event): void
    {
        Audit::record('module.enabled', properties: ['module' => $event->module->name]);
    }

    public function onModuleDisabled(ModuleDisabled $event): void
    {
        Audit::record('module.disabled', properties: ['module' => $event->module->name]);
    }

    public function onModuleUninstalled(ModuleUninstalled $event): void
    {
        Audit::record('module.uninstalled', properties: ['module' => $event->module->name]);
    }

    /** @return array<class-string, string> */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Logout::class => 'onLogout',
            PasswordReset::class => 'onPasswordReset',
            ModuleEnabled::class => 'onModuleEnabled',
            ModuleDisabled::class => 'onModuleDisabled',
            ModuleUninstalled::class => 'onModuleUninstalled',
        ];
    }
}
