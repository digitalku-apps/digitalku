<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

use Digitalku\Core\Auth\Notifications\NewDeviceLogin;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Known devices (dk_user_devices) and active database sessions of a user. */
class Devices
{
    public function __construct(private readonly ConnectionInterface $db) {}

    /** Record the device of a successful login; notifies on a new device. */
    public function record(Model $user, Request $request): bool
    {
        $agent = (string) $request->userAgent();
        $ip = (string) $request->ip();
        $fingerprint = hash('sha256', $agent.'|'.self::subnet($ip));
        $table = $this->db->table('dk_user_devices');

        $updated = $table->clone()->where('user_id', $user->getKey())->where('fingerprint', $fingerprint)
            ->update(['last_seen_at' => now(), 'ip' => $ip]);

        if ($updated > 0) {
            return false;
        }

        $hadDevices = $table->clone()->where('user_id', $user->getKey())->exists();

        $table->clone()->insert([
            'user_id' => $user->getKey(),
            'fingerprint' => $fingerprint,
            'user_agent' => Str::limit($agent, 1000, ''),
            'ip' => $ip,
            'first_seen_at' => now(),
            'last_seen_at' => now(),
        ]);

        if ($hadDevices && setting('security.session.notify_new_device', true)
            && filled($user->getAttribute('email')) && Mail::isConfigured()) {
            (new NewDeviceLogin(UserAgent::parse($agent)->label(), $ip, now()->toDateTimeString()))
                ->sendTo((string) $user->getAttribute('email'));
        }

        return true;
    }

    /** @return list<array{id: string, agent: UserAgent, ip: ?string, last_active: int, current: bool}> */
    public function sessions(Model $user, ?string $currentId): array
    {
        if (! $this->usesDatabaseSessions()) {
            return [];
        }

        return $this->db->table(config('session.table', 'sessions'))
            ->where('user_id', $user->getKey())->orderByDesc('last_activity')->get()
            ->map(fn (object $row) => [
                'id' => (string) $row->id,
                'agent' => UserAgent::parse($row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => (int) $row->last_activity,
                'current' => $row->id === $currentId,
            ])->values()->all();
    }

    /** @return list<array{agent: UserAgent, ip: ?string, first_seen_at: string, last_seen_at: string}> */
    public function known(Model $user): array
    {
        return $this->db->table('dk_user_devices')->where('user_id', $user->getKey())->orderByDesc('last_seen_at')->get()
            ->map(fn (object $row) => [
                'agent' => UserAgent::parse($row->user_agent),
                'ip' => $row->ip,
                'first_seen_at' => (string) $row->first_seen_at,
                'last_seen_at' => (string) $row->last_seen_at,
            ])->values()->all();
    }

    /** End every session of the user except the current one. */
    public function logoutOthers(Model $user, ?string $currentId): void
    {
        if ($this->usesDatabaseSessions()) {
            $this->db->table(config('session.table', 'sessions'))
                ->where('user_id', $user->getKey())
                ->when($currentId, fn ($q) => $q->where('id', '!=', $currentId))
                ->delete();
        }

        // Invalidate "remember me" cookies on other browsers.
        $user->forceFill(['remember_token' => Str::random(60)])->saveQuietly();
    }

    public function usesDatabaseSessions(): bool
    {
        return config('session.driver') === 'database';
    }

    /** IPv4 /24 or IPv6 /64, so a changing last octet is the same device. */
    public static function subnet(string $ip): string
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $bin = (string) inet_pton($ip);

            return (string) inet_ntop(substr($bin, 0, 8).str_repeat("\0", 8));
        }

        return preg_replace('/\.\d+$/', '.0', $ip) ?? $ip;
    }
}
