<?php
/**
 * SMCstylus_MainCore – SVG Sanitizer.
 *
 * Cleans an uploaded SVG so it can be stored and served from the
 * media directory: only a fixed list of drawing elements and
 * attributes survives a DOM walk, and the file written is the one
 * re-serialised from that DOM, never the uploaded bytes.
 *
 * Refused outright: anything over MAX_BYTES, input that is not
 * UTF-8, any DOCTYPE (no DTD, so no entity can be declared,
 * loaded or expanded: no XXE, no billion laughs), XML that does
 * not parse, and a root that is not an SVG element.
 *
 * Removed: every element or attribute off the list (script,
 * foreignObject, style, image, a, animate, set, every on*
 * handler, foreign namespaces), comments and processing
 * instructions, href / xlink:href not starting with '#', and any
 * attribute value calling a function other than url(#id), rgb(a),
 * hsl(a) or a transform (so no external url(), image-set(),
 * image(), src(), cross-fade(), element(), expression()), or with
 * a CSS escape, a comment, @import or javascript:.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Security;

use Magento\Framework\Exception\LocalizedException;

class SvgSanitizer
{
    public const MAX_BYTES = 204800;

    private const SVG_NS = 'http://www.w3.org/2000/svg';
    private const XLINK_NS = 'http://www.w3.org/1999/xlink';

    private const ELEMENTS = [
        'svg', 'g', 'defs', 'symbol', 'use', 'title', 'desc', 'path', 'rect', 'circle', 'ellipse', 'line',
        'polyline', 'polygon', 'text', 'tspan', 'linearGradient', 'radialGradient', 'stop', 'clipPath', 'mask',
        'pattern', 'marker',
    ];

    private const ATTRIBUTES = [
        'id', 'class', 'style', 'href', 'version', 'viewBox', 'preserveAspectRatio', 'width', 'height', 'x', 'y',
        'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'fx', 'fy', 'dx', 'dy', 'd', 'points', 'transform',
        'fill', 'fill-opacity', 'fill-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin',
        'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset', 'stroke-opacity', 'opacity', 'color',
        'display', 'visibility', 'overflow', 'clip-path', 'clip-rule', 'mask', 'vector-effect', 'shape-rendering',
        'offset', 'stop-color', 'stop-opacity', 'gradientUnits', 'gradientTransform', 'spreadMethod',
        'patternUnits', 'patternContentUnits', 'patternTransform', 'clipPathUnits', 'maskUnits',
        'maskContentUnits', 'markerWidth', 'markerHeight', 'markerUnits', 'refX', 'refY', 'orient',
        'marker-start', 'marker-mid', 'marker-end', 'font-family', 'font-size', 'font-weight', 'font-style',
        'text-anchor', 'dominant-baseline', 'letter-spacing',
    ];

    /**
     * The cleaned SVG, re-serialised from the DOM.
     *
     * @param string $svg
     * @return string
     * @throws LocalizedException When the input is refused
     */
    public function clean(string $svg): string
    {
        if ($svg === '' || strlen($svg) > self::MAX_BYTES) {
            throw new LocalizedException(__('The SVG must be between 1 byte and %1 KB.', self::MAX_BYTES / 1024));
        }
        // UTF-8 only, so the DOCTYPE search below cannot be dodged with another encoding.
        if (!mb_check_encoding($svg, 'UTF-8') || str_contains($svg, "\0") || stripos($svg, '<!DOCTYPE') !== false
            || stripos($svg, '<!ENTITY') !== false) {
            throw new LocalizedException(__('The SVG has a DOCTYPE or is not UTF-8 text, it is refused.'));
        }

        $doc = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        // No LIBXML_NOENT / LIBXML_DTDLOAD: entities are neither loaded nor expanded; NONET: no network.
        $loaded = $doc->loadXML($svg, LIBXML_NONET);
        $errors = libxml_get_errors();
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $doc->documentElement;
        if (!$loaded || $errors || $doc->doctype !== null || $root === null
            || $root->namespaceURI !== self::SVG_NS || $root->localName !== 'svg') {
            throw new LocalizedException(__('The file is not a readable SVG image.'));
        }

        $this->walk($root);

        return (string)$doc->saveXML($root);
    }

    /**
     * Remove what is not on the lists from an allowed element and its descendants.
     *
     * @param \DOMElement $el
     * @return void
     */
    private function walk(\DOMElement $el): void
    {
        foreach (iterator_to_array($el->attributes) as $attr) {
            if (!$this->attributeAllowed($attr)) {
                $el->removeAttributeNode($attr);
            }
        }
        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof \DOMElement
                && $child->namespaceURI === self::SVG_NS && in_array($child->localName, self::ELEMENTS, true)) {
                $this->walk($child);
            } elseif (!($child instanceof \DOMText) || $child instanceof \DOMCdataSection) {
                // elements off the list, comments, processing instructions, CDATA
                $el->removeChild($child);
            }
        }
    }

    /**
     * Whether one attribute may stay: on the list by namespace and name, with a harmless value.
     *
     * @param \DOMAttr $attr
     * @return bool
     */
    private function attributeAllowed(\DOMAttr $attr): bool
    {
        $name = $attr->localName;
        $value = $attr->value;
        if ($attr->namespaceURI === self::XLINK_NS) {
            return $name === 'href' && str_starts_with($value, '#');
        }
        if ($attr->namespaceURI !== null || !in_array($name, self::ATTRIBUTES, true)) {
            return false;
        }
        if ($name === 'href') {
            return str_starts_with($value, '#');
        }
        // Functions are allow-listed: url(#id), colours and transforms. Any other "(" left over (url() to
        // elsewhere, image-set(), image(), src(), cross-fade(), element(), expression(), ...) drops the attribute.
        $rest = preg_replace([
            '/url\(\s*([\'"]?)#[A-Za-z0-9_.:-]+\1\s*\)/i',
            '/(?<![\w-])(rgba?|hsla?|matrix|translate|rotate|scale|skewX|skewY)\(/i',
        ], '', $value);

        return !preg_match('/[(\\\\<>]|\/\*|@import|javascript:/i', (string)$rest);
    }
}
