<?php

declare(strict_types=1);

namespace Digitalku\Core\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer as Sanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Allowlist sanitizer for rich text from the editor (Tiptap). Keeps headings,
 * formatting, lists, quotes, code, links, tables, images, YouTube embeds and
 * text alignment; drops everything else (scripts, event handlers, other styles).
 */
final class HtmlSanitizer
{
    private static ?Sanitizer $instance = null;

    public static function clean(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        return (self::$instance ??= new Sanitizer(self::config()))->sanitize($html);
    }

    public static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['https', 'http', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'http'])
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->withMaxInputLength(500_000);

        foreach (['p', 'h2', 'h3', 'h4'] as $block) {
            $config = $config->allowElement($block, ['style']);
        }

        // Unknown wrappers are unwrapped (text kept) instead of dropped.
        foreach (['span', 'font', 'section', 'article', 'header', 'footer', 'main', 'center', 'small', 'big'] as $wrapper) {
            $config = $config->blockElement($wrapper);
        }

        foreach (['strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'mark', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code', 'br', 'hr', 'thead', 'tbody', 'tr'] as $element) {
            $config = $config->allowElement($element);
        }

        return $config
            ->allowElement('a', ['href', 'target', 'rel'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->allowElement('table')
            ->allowElement('th', ['colspan', 'rowspan', 'style'])
            ->allowElement('td', ['colspan', 'rowspan', 'style'])
            ->allowElement('img', ['src', 'alt', 'title', 'width', 'height'])
            ->allowElement('div', ['data-youtube-video'])
            ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen', 'frameborder'])
            ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
            {
                public function getSupportedElements(): array
                {
                    return ['p', 'h2', 'h3', 'h4', 'th', 'td'];
                }

                public function getSupportedAttributes(): array
                {
                    return ['style'];
                }

                /** Only text-align survives. */
                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return preg_match('/text-align:\s*(left|right|center|justify)/i', $value, $m) ? 'text-align: '.strtolower($m[1]) : null;
                }
            })
            ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
            {
                public function getSupportedElements(): array
                {
                    return ['iframe'];
                }

                public function getSupportedAttributes(): array
                {
                    return ['src'];
                }

                /** Only YouTube embeds. */
                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return preg_match('#^https://www\.youtube(-nocookie)?\.com/embed/[\w-]{6,20}(\?[\w=&;%-]*)?$#', $value) ? $value : null;
                }
            });
    }
}
