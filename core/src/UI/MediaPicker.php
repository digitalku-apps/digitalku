<?php

declare(strict_types=1);

namespace Digitalku\Core\UI;

use Closure;

/**
 * Optional "choose from media" support. Core has no media library of its own;
 * a module (module-media) registers a Livewire component here. When one is
 * registered and the user may use it, image/file fields and the editor's image
 * button offer it next to the normal upload / URL prompt.
 *
 * The component runs inside the "dk-media-picker" drawer and dispatches the
 * browser event dk-media-picked with { id, url, thumb, name, alt, kind }.
 * Picked values are stored as URLs (absolute or starting with "/").
 */
class MediaPicker
{
    public const DRAWER = 'dk-media-picker';

    private ?string $component = null;

    /** @var (Closure(): bool)|null */
    private ?Closure $authorize = null;

    /** @param  (Closure(): bool)|null  $authorize  e.g. fn () => Gate::allows('media.files.view') */
    public function register(string $component, ?Closure $authorize = null): self
    {
        $this->component = $component;
        $this->authorize = $authorize;

        return $this;
    }

    public function forget(): self
    {
        $this->component = null;
        $this->authorize = null;

        return $this;
    }

    public function component(): ?string
    {
        return $this->component;
    }

    public function available(): bool
    {
        return $this->component !== null && ($this->authorize === null || (bool) ($this->authorize)());
    }

    /** A value that came from the picker (a URL) rather than a stored path. */
    public static function isUrl(mixed $value): bool
    {
        return is_string($value) && preg_match('#^(https?://|/)#i', $value) === 1 && ! str_starts_with($value, '//');
    }

    /** @param  list<string>  $extensions */
    public static function urlHasExtension(string $url, array $extensions): bool
    {
        if ($extensions === []) {
            return true;
        }
        $path = (string) parse_url($url, PHP_URL_PATH);

        return in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), array_map('strtolower', $extensions), true);
    }
}
