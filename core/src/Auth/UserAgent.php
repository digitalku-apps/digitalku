<?php

declare(strict_types=1);

namespace Digitalku\Core\Auth;

/** Minimal user-agent summary for session/device lists. */
final readonly class UserAgent
{
    public function __construct(
        public string $browser,
        public string $platform,
        public bool $mobile,
    ) {}

    public static function parse(?string $agent): self
    {
        $agent ??= '';

        $browser = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') || str_contains($agent, 'CriOS') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => '?',
        };

        $platform = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS X') || str_contains($agent, 'Macintosh') => 'macOS',
            str_contains($agent, 'CrOS') => 'ChromeOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => '?',
        };

        return new self($browser, $platform, (bool) preg_match('/Mobile|Android|iPhone/', $agent));
    }

    public function label(): string
    {
        return $this->browser.' · '.$this->platform;
    }
}
