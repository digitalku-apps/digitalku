<?php

declare(strict_types=1);

namespace App\Desa\Support;

use Digitalku\Core\UI\MediaPicker;
use Illuminate\Support\Facades\Storage;

/**
 * Photo lists stored as [{url, keterangan}]: media-library URLs, or paths on our disk
 * (shown as URLs in the editor and turned back into paths on save).
 */
final class Galeri
{
    /**
     * Editor input → stored list.
     *
     * @return list<array{url: string, keterangan: string|null}>|null
     */
    public static function bersihkan(mixed $items, string $disk): ?array
    {
        $out = [];
        $base = Storage::disk($disk)->url('');
        foreach ((array) $items as $item) {
            $url = is_array($item) ? trim((string) ($item['url'] ?? '')) : '';
            $keterangan = is_array($item) ? (mb_substr(trim((string) ($item['keterangan'] ?? '')), 0, 300) ?: null) : null;
            if ($base !== '' && str_starts_with($url, $base) && ! str_contains($url, '..')) {
                $out[] = ['url' => mb_substr(substr($url, strlen($base)), 0, 2000), 'keterangan' => $keterangan];
            } elseif ($url !== '' && (MediaPicker::isUrl($url) || str_starts_with($url, '/'))) {
                $out[] = ['url' => mb_substr($url, 0, 2000), 'keterangan' => $keterangan];
            }
        }

        return $out !== [] ? array_slice($out, 0, 100) : null;
    }

    /**
     * Stored list → URLs (for the editor and for themes).
     *
     * @param  array<int, mixed>|null  $items
     * @return list<array{url: string, keterangan: string|null}>
     */
    public static function tampil(?array $items, string $disk): array
    {
        $out = [];
        foreach ($items ?? [] as $item) {
            if (is_array($item) && is_string($item['url'] ?? null) && $item['url'] !== '') {
                $out[] = ['url' => (string) Media::url($item['url'], $disk), 'keterangan' => is_string($item['keterangan'] ?? null) ? $item['keterangan'] : null];
            }
        }

        return $out;
    }

    /**
     * Remove the files we own from a stored list.
     *
     * @param  array<int, mixed>|null  $items
     */
    public static function hapus(?array $items, string $disk): void
    {
        foreach ($items ?? [] as $item) {
            if (is_array($item) && is_string($item['url'] ?? null)) {
                Media::delete($item['url'], $disk);
            }
        }
    }

    /**
     * Remove our files that an edit dropped from the list.
     *
     * @param  array<int, mixed>|null  $lama
     * @param  array<int, mixed>|null  $baru
     */
    public static function hapusYangDibuang(?array $lama, ?array $baru, string $disk): void
    {
        $tetap = array_column($baru ?? [], 'url');
        self::hapus(array_values(array_filter($lama ?? [], fn ($i) => is_array($i) && ! in_array($i['url'] ?? null, $tetap, true))), $disk);
    }

    /** YouTube/Vimeo watch URL → privacy-friendly embed URL, or null for anything else. */
    public static function embed(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('#vimeo\.com/(?:video/)?(\d{5,12})#', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }

    /** YouTube thumbnail for a video URL (null for Vimeo). */
    public static function thumbnail(?string $url): ?string
    {
        return $url !== null && preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $url, $m)
            ? 'https://i.ytimg.com/vi/'.$m[1].'/hqdefault.jpg' : null;
    }
}
