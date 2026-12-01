<?php

declare(strict_types=1);

namespace Digitalku\Core\Logs;

use Illuminate\Support\Carbon;

/**
 * Laravel log files in storage/logs: listing, parsing into entries (newest
 * first) and masking secrets before they are shown (spec 09 §8).
 */
final class LogFiles
{
    /** Only the end of big files is parsed. */
    public const MAX_BYTES = 5 * 1024 * 1024;

    private const HEADER = '/^\[(\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:[+-]\d{2}:?\d{2}|Z)?)\]\s+([\w-]+)\.(\w+):\s?/m';

    public const LEVELS = ['emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug'];

    public function __construct(private readonly string $directory) {}

    public static function default(): self
    {
        return new self(storage_path('logs'));
    }

    /** @return list<array{name: string, size: int, modified: Carbon}> newest first */
    public function files(): array
    {
        $files = [];
        foreach (glob($this->directory.'/*.log') ?: [] as $path) {
            $files[] = ['name' => basename($path), 'size' => (int) filesize($path), 'modified' => Carbon::createFromTimestamp((int) filemtime($path))];
        }
        usort($files, fn ($a, $b) => $b['modified'] <=> $a['modified']);

        return $files;
    }

    /** Absolute path of a log file, or null when the name is not a log in the folder. */
    public function path(string $name): ?string
    {
        if ($name !== basename($name) || ! str_ends_with($name, '.log')) {
            return null;
        }
        $path = $this->directory.'/'.$name;

        return is_file($path) ? $path : null;
    }

    /** @return array{entries: list<array{time: string, env: string, level: string, message: string, details: string}>, truncated: bool} */
    public function entries(string $name): array
    {
        $path = $this->path($name);
        if ($path === null) {
            return ['entries' => [], 'truncated' => false];
        }

        $size = (int) filesize($path);
        $truncated = $size > self::MAX_BYTES;
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return ['entries' => [], 'truncated' => false];
        }
        if ($truncated) {
            fseek($handle, -self::MAX_BYTES, SEEK_END);
        }
        $content = (string) stream_get_contents($handle);
        fclose($handle);

        return ['entries' => array_reverse($this->parse($content)), 'truncated' => $truncated];
    }

    /** @return list<array{time: string, env: string, level: string, message: string, details: string}> */
    public function parse(string $content): array
    {
        if (preg_match_all(self::HEADER, $content, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER) === 0) {
            return [];
        }

        $entries = [];
        foreach ($matches as $i => $match) {
            $start = $match[0][1] + strlen($match[0][0]);
            $end = isset($matches[$i + 1]) ? $matches[$i + 1][0][1] : strlen($content);
            $body = self::mask(rtrim(substr($content, $start, $end - $start)));
            [$message, $details] = array_pad(explode("\n", $body, 2), 2, '');

            $entries[] = [
                'time' => $match[1][0],
                'env' => $match[2][0],
                'level' => strtolower($match[3][0]),
                'message' => $message,
                'details' => $details,
            ];
        }

        return $entries;
    }

    /** Hide passwords, tokens and keys (key=value, "key":"value", Bearer …). */
    public static function mask(string $text): string
    {
        $keys = 'password|passwd|pwd|secret|token|api[_-]?key|private[_-]?key|authorization|cookie|recovery_codes|two_factor_secret';
        $text = (string) preg_replace('/\b(Bearer|Basic)\s+[A-Za-z0-9._~+\/=-]+/i', '$1 ********', $text);

        return (string) preg_replace('/("?(?:[\w-]*(?:'.$keys.')[\w-]*)"?\s*[:=]>?\s*)(?!(?:Bearer|Basic) )("(?:[^"\\\\]|\\\\.)*"|\'[^\']*\'|[^\s,}\]]+)/i', '$1"********"', $text);
    }

    public function delete(string $name): bool
    {
        $path = $this->path($name);

        return $path !== null && unlink($path);
    }

    /** Delete log files not modified for $days days. @return int deleted files */
    public function prune(int $days): int
    {
        $deleted = 0;
        $limit = now()->subDays($days)->getTimestamp();
        foreach (glob($this->directory.'/*.log') ?: [] as $path) {
            if ((int) filemtime($path) < $limit && unlink($path)) {
                $deleted++;
            }
        }

        return $deleted;
    }
}
