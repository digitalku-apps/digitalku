<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use DateTimeInterface;

/**
 * Meta of the current frontend page (title, description, share image, ...).
 * Set it from a controller or view: page_meta()->title('Wisuda 2026')->image($url);
 * <x-dk::theme.head /> renders it; module-seo adds Open Graph, canonical,
 * robots and structured data, and fills defaults from its settings.
 */
class PageMeta
{
    public ?string $title = null;

    public ?string $description = null;

    public ?string $image = null;

    public string $type = 'website';

    public ?string $canonical = null;

    public bool $noindex = false;

    public ?DateTimeInterface $publishedAt = null;

    public ?DateTimeInterface $modifiedAt = null;

    /** @var array<string, mixed> anything else a module wants to pass along */
    public array $extra = [];

    private bool $resolved = false;

    public function title(?string $title): static
    {
        $this->title = $title !== null && trim($title) !== '' ? trim($title) : null;

        return $this;
    }

    public function description(?string $description): static
    {
        $text = $description !== null ? trim((string) preg_replace('/\s+/u', ' ', strip_tags($description))) : '';
        $this->description = $text !== '' ? mb_strimwidth($text, 0, 300, '…') : null;

        return $this;
    }

    public function image(?string $url): static
    {
        $this->image = $url !== null && $url !== '' ? $url : null;

        return $this;
    }

    /** website | article | profile | ... (Open Graph type) */
    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function canonical(?string $url): static
    {
        $this->canonical = $url;

        return $this;
    }

    public function noindex(bool $noindex = true): static
    {
        $this->noindex = $noindex;

        return $this;
    }

    public function dates(?DateTimeInterface $published, ?DateTimeInterface $modified = null): static
    {
        $this->publishedAt = $published;
        $this->modifiedAt = $modified;

        return $this;
    }

    public function with(string $key, mixed $value): static
    {
        $this->extra[$key] = $value;

        return $this;
    }

    /** Runs the HeadRegistry resolvers once (fills defaults) before rendering. */
    public function resolve(): static
    {
        if (! $this->resolved) {
            $this->resolved = true;
            app(HeadRegistry::class)->prepare($this);
        }

        return $this;
    }

    /** <title> text: "Page · Site" unless a formatter was registered. */
    public function documentTitle(string $siteName): string
    {
        return app(HeadRegistry::class)->formatTitle($this->title, $siteName);
    }
}
