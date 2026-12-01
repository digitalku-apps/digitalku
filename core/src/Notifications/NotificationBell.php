<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;
use Livewire\Component;

/** Top bar bell: unread count and the latest notifications. Polls every minute. */
class NotificationBell extends Component
{
    public function open(string $id): mixed
    {
        $notification = $this->mine()->whereKey($id)->firstOrFail();
        $notification->markAsRead();
        $url = $notification->data['url'] ?? null;

        return is_string($url) && $url !== '' ? $this->redirect($url) : null;
    }

    public function markAllRead(): void
    {
        $this->mine()->whereNull('read_at')->update(['read_at' => now()]);
    }

    public function render(): View
    {
        return view('dk::livewire.notification-bell', [
            'unread' => $this->mine()->whereNull('read_at')->count(),
            'latest' => $this->mine()->latest()->limit(8)->get(),
        ]);
    }

    /** @return Builder<DatabaseNotification> notifications of the signed-in user */
    public static function mine(): Builder
    {
        $user = auth()->user();
        abort_unless($user instanceof Model, 403);

        return DatabaseNotification::query()
            ->where('notifiable_type', $user->getMorphClass())
            ->where('notifiable_id', $user->getKey());
    }
}
