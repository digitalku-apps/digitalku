<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Digitalku\Core\Auth\Mail;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/** Profile → Notifications: channels per notification type. */
class NotificationPreferences extends Component
{
    public function toggle(string $type, string $channel): void
    {
        $definition = app(NotificationRegistry::class)->get($type);
        abort_if($definition === null || $definition->isMandatory() || ! in_array($channel, NotificationRegistry::CHANNELS, true), 422);

        $channels = app(NotificationChannels::class);
        $current = $channels->chosen($this->user(), $type);
        $next = in_array($channel, $current, true) ? array_values(array_diff($current, [$channel])) : [...$current, $channel];
        sort($next);
        $defaults = $definition->defaultChannels();
        sort($defaults);

        $channels->choose($this->user(), $type, $next === $defaults ? null : $next);
        $this->dispatch('dk-toast', message: __('dk::ui.form.saved'));
    }

    public function render(): View
    {
        $channels = app(NotificationChannels::class);
        $groups = [];
        foreach (app(NotificationRegistry::class)->all() as $type) {
            $groups[$type->getGroup()][] = ['type' => $type, 'chosen' => $channels->chosen($this->user(), $type->key)];
        }

        return view('dk::livewire.notification-preferences', ['groups' => $groups, 'mailReady' => Mail::isConfigured()]);
    }

    private function user(): Authenticatable
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        return $user;
    }
}
