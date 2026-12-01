<?php

declare(strict_types=1);

namespace Filagora\Newsletters\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Keeps rich text to the markup an email may hold. Campaign mail and its preview print rich text
 * as HTML, so it passes through here on the way out, whatever wrote it. It keeps what the editor
 * produces, including inline styles and the tracked-link class names.
 */
class EmailHtml
{
    private const LINK_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    private ?HtmlSanitizer $sanitizer = null;

    public function clean(string $html): string
    {
        return $html === '' ? '' : $this->sanitizer()->sanitize($html);
    }

    /**
     * A button's address, or an empty string when it is not one a mail may link to.
     */
    public function link(string $url): string
    {
        // Browsers ignore spaces and control characters inside a scheme.
        $compact = (string) preg_replace('/[\x00-\x20]+/', '', $url);

        if (! preg_match('/^([a-z][a-z0-9+.\-]*):/i', $compact, $match)) {
            return $url;
        }

        return in_array(strtolower($match[1]), self::LINK_SCHEMES, true) ? $url : '';
    }

    private function sanitizer(): HtmlSanitizer
    {
        if ($this->sanitizer !== null) {
            return $this->sanitizer;
        }

        $config = (new HtmlSanitizerConfig)
            ->allowSafeElements()
            ->allowRelativeLinks()
            ->allowRelativeMedias()
            ->allowLinkSchemes(self::LINK_SCHEMES)
            ->withMaxInputLength(-1);

        foreach (['class', 'style', 'data-color', 'data-cols', 'data-col-span', 'data-from-breakpoint', 'data-id', 'data-type'] as $attribute) {
            $config = $config->allowAttribute($attribute, '*');
        }

        $config = $config->allowAttribute('width', 'img')->allowAttribute('height', 'img');

        return $this->sanitizer = new HtmlSanitizer($config);
    }
}
