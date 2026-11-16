<?php
/**
 * SMCstylus_MainCore – shared icon markup.
 *
 * Ready-to-print HTML for icons: a checked inline SVG (a Remix shape from RemixSvg, or an uploaded custom SVG cleaned
 * by SvgSanitizer and normalised on its root) colored through fill, and an img tag for a stored image. Nothing stored
 * is printed unchecked: an SVG with the Remix shape is printed as it is, any other is cleaned again by customSvg().
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Icon;

use Magento\Framework\Exception\LocalizedException;
use SMCstylus\MainCore\Model\Security\SvgSanitizer;

class IconMarkup
{
    public const COLOR = '/^#[0-9a-f]{6}$/D';

    /** The Remix shape: what RemixSvg returns. */
    public const REMIX_SHAPE = '#^<svg xmlns="http://www\.w3\.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="[MmLlHhVvCcSsQqTtAaZz0-9eE.,+\s-]{1,4096}"/></svg>$#D';

    public const MAX_SVG_BYTES = 65536;

    private const NUM = '-?(?:\d+\.?\d*|\.\d+)';

    public function __construct(
        private readonly SvgSanitizer $sanitizer,
        private readonly IconImageStore $imageStore
    ) {
    }

    /**
     * A custom SVG made safe and uniform: sanitized, with a viewBox, no fixed size, drawn in the text color.
     *
     * @throws LocalizedException
     */
    public function customSvg(string $raw): string
    {
        if (strlen($raw) > self::MAX_SVG_BYTES) {
            throw new LocalizedException(__('The SVG is larger than %1 KB.', self::MAX_SVG_BYTES / 1024));
        }
        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        // the sanitizer output has no DOCTYPE; NONET and no DTD loading anyway
        $loaded = $doc->loadXML($this->sanitizer->clean($raw), LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $root = $doc->documentElement;
        if (!$loaded || $root === null) {
            throw new LocalizedException(__('The file is not a readable SVG image.'));
        }
        $n = self::NUM;
        if (!preg_match("/^\\s*$n(?:[\\s,]+$n){3}\\s*$/D", $root->getAttribute('viewBox'))) {
            throw new LocalizedException(__('The SVG needs a viewBox.'));
        }
        // no fixed size, and no root style/class: an icon must not be able to position itself over the page
        foreach (['width', 'height', 'style', 'class'] as $attr) {
            $root->removeAttribute($attr);
        }
        // existing attributes keep their place, new ones are appended: a second pass changes nothing
        $root->setAttribute('fill', 'currentColor');
        $root->setAttribute('aria-hidden', 'true');
        $root->setAttribute('focusable', 'false');

        return (string)$doc->saveXML($root);
    }

    /**
     * The stored SVG with the color as its fill and stroke: a Remix shape as it is, any other SVG cleaned again by customSvg().
     * Null when the color is not #rrggbb or the SVG cannot be cleaned.
     */
    public function svgHtml(?string $stored, string $color): ?string
    {
        if ($stored === null || !preg_match(self::COLOR, $color)) {
            return null;
        }
        $svg = $stored;
        if (!preg_match(self::REMIX_SHAPE, $stored)) {
            try {
                $svg = $this->customSvg($stored);
            } catch (\Throwable) {
                return null;
            }
        }

        // outline icons draw with stroke too: both take the color
        return str_replace(['fill="currentColor"', 'stroke="currentColor"'], ['fill="' . $color . '"', 'stroke="' . $color . '"'], $svg);
    }

    /** An img tag for a stored image, relative media path in. */
    public function imgHtml(string $rel, int $size, string $class, string $alt = ''): string
    {
        $e = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<img class="' . $e($class) . '" src="' . $e($this->imageStore->url($rel)) . '" alt="' . $e($alt)
            . '" width="' . $size . '" height="' . $size . '" loading="lazy">';
    }
}
