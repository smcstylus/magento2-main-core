<?php
/**
 * SMCstylus_MainCore – Remix Icon as inline SVG.
 *
 * Returns one icon of the bundled Remix Icon symbol sprite (Resources/remixicon, v4.9.1) as a small standalone
 * <svg>, so a storefront can draw it inline without loading the icon font. Only the symbol's viewBox and the d
 * attribute of its <path> are carried over, each checked against a strict pattern; the output is built here, never
 * copied from the sprite, and the sprite is read without DTD, entities or network (XMLReader).
 *
 * The icon takes the text colour (fill="currentColor") and is hidden from assistive technology (aria-hidden):
 * the caller supplies the visible or visually-hidden text.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Icon;

use Magento\Framework\App\CacheInterface;

class RemixSvg
{
    private const SPRITE = '/../../Resources/remixicon/remixicon.symbol.svg';
    private const CACHE_PREFIX = 'smc_remix_svg_';

    /**
     * Path data alphabet: commands, numbers, separators.
     */
    private const PATH_DATA = '/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,+\s-]{1,4096}$/D';

    /**
     * @var CacheInterface
     */
    private CacheInterface $cache;

    /**
     * @var string
     */
    private string $sprite;

    /**
     * @var array<string,string|null>
     */
    private array $memo = [];

    /**
     * @param CacheInterface $cache
     * @param string|null $sprite Alternative sprite file (self-checks only)
     */
    public function __construct(CacheInterface $cache, ?string $sprite = null)
    {
        $this->cache = $cache;
        $this->sprite = $sprite ?? __DIR__ . self::SPRITE;
    }

    /**
     * Standalone sanitized SVG of a Remix icon ("file-pdf-2-fill", without the "ri-" prefix), null for an unknown
     * or malformed name.
     *
     * @param string $name
     * @return string|null
     */
    public function get(string $name): ?string
    {
        if (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $name) || strlen($name) > 64) {
            return null;
        }
        if (array_key_exists($name, $this->memo)) {
            return $this->memo[$name];
        }

        $key = self::CACHE_PREFIX . md5($this->sprite) . '_' . $name;
        $hit = $this->cache->load($key);
        if (is_string($hit) && $hit !== '') {
            return $this->memo[$name] = $hit;
        }

        $svg = $this->extract($name);
        if ($svg !== null) {
            $this->cache->save($svg, $key, [], null);
        }
        return $this->memo[$name] = $svg;
    }

    /**
     * Reads the symbol out of the sprite.
     *
     * @param string $name
     * @return string|null
     */
    private function extract(string $name): ?string
    {
        if (!is_file($this->sprite)) {
            return null;
        }
        $reader = new \XMLReader();
        $previous = libxml_use_internal_errors(true);
        try {
            // no LIBXML_NOENT, no LIBXML_DTDLOAD: nothing external is ever loaded
            if (!$reader->open($this->sprite, null, LIBXML_NONET | LIBXML_NOCDATA)) {
                return null;
            }
            $id = 'ri-' . $name;
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::DOC_TYPE) {
                    return null;
                }
                if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'symbol'
                    || $reader->getAttribute('id') !== $id) {
                    continue;
                }
                $viewBox = (string)$reader->getAttribute('viewBox');
                $d = $this->pathOf($reader);
                if ($viewBox !== '0 0 24 24' || $d === null || !preg_match(self::PATH_DATA, $d)) {
                    return null;
                }
                return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" '
                    . 'aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';
            }
            return null;
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    /**
     * The d attribute of the symbol's only <path>, null when the symbol holds anything else.
     *
     * @param \XMLReader $reader Positioned on the <symbol>
     * @return string|null
     */
    private function pathOf(\XMLReader $reader): ?string
    {
        if ($reader->isEmptyElement) {
            return null;
        }
        $d = null;
        $depth = $reader->depth;
        while ($reader->read() && $reader->depth > $depth) {
            if ($reader->nodeType !== \XMLReader::ELEMENT) {
                continue;
            }
            if ($reader->localName !== 'path' || $d !== null) {
                return null;
            }
            $d = $reader->getAttribute('d');
        }
        return $d;
    }
}
