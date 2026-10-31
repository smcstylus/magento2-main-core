<?php
/**
 * SMCstylus_MainCore – any bundled icon as inline SVG.
 *
 * fromClass() takes an icon value exactly as the admin icon picker stores it ("ri-home-line", "smc-fa6s fa-house",
 * "smc-fa6r fa-heart", "smc-fa6b fa-github", "smc-bi bi-cart") and returns that icon as a small standalone,
 * sanitized inline <svg>, so a storefront can draw it without loading the icon font. The SVG comes from the official
 * symbol sprite bundled for the library (Resources/): Remix Icon (through RemixSvg), Font Awesome Free 6 solid /
 * regular / brands, Bootstrap Icons. Libraries without an official SVG source (Font Awesome 4.7, the theme's own icon
 * fonts) and icons the sanitizer does not accept give null: the caller falls back to the font.
 *
 * The sprite is read without DTD, entities or network (XMLReader). Only svg/path/viewBox/fill/fill-rule come out,
 * rebuilt here from values checked against strict patterns, never copied; a symbol holding any other element or
 * attribute is refused. The icon takes the text colour (fill="currentColor") and is aria-hidden.
 *
 * Font Awesome aliases (fa-home, fa-gear...) have no symbol of their own: they resolve through the library
 * stylesheet's codepoint to the glyph name the sprite uses. Results, misses included, are cached in the Magento cache.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Icon;

use Magento\Framework\App\CacheInterface;
use SMCstylus\MainCore\Model\IconFontProvider;

class IconSvg
{
    private const CACHE_PREFIX = 'smc_icon_svg_';
    private const MISS = '-';

    /**
     * Sprite per library (under Resources/) and the glyph prefix its symbol ids lack. Libraries not listed here
     * ("fa47", "remix") have no sprite of their own: Remix is delegated to RemixSvg, Font Awesome 4.7 has no SVG.
     */
    private const SPRITES = [
        'fa6s' => ['file' => 'fontawesome/solid.svg', 'prefix' => 'fa-'],
        'fa6r' => ['file' => 'fontawesome/regular.svg', 'prefix' => 'fa-'],
        'fa6b' => ['file' => 'fontawesome/brands.svg', 'prefix' => 'fa-'],
        'bi' => ['file' => 'bootstrap-icons/bootstrap-icons.svg', 'prefix' => 'bi-'],
    ];

    private const PATH_DATA = '/^[MmLlHhVvCcSsQqTtAaZz0-9eE.,+\s-]{1,6144}$/D';
    private const VIEW_BOX = '/^0 0 ([1-9][0-9]{0,3}) ([1-9][0-9]{0,3})$/D';
    private const MAX_PATHS = 8;

    /**
     * @var string
     */
    private string $resources;

    /**
     * @var array<string,string|null>
     */
    private array $memo = [];

    /**
     * @param CacheInterface $cache
     * @param IconFontProvider $fonts
     * @param RemixSvg $remix
     * @param string|null $resources Alternative Resources directory (self-checks only)
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly IconFontProvider $fonts,
        private readonly RemixSvg $remix,
        ?string $resources = null
    ) {
        $this->resources = rtrim($resources ?? dirname(__DIR__, 2) . '/Resources', '/');
    }

    /**
     * Inline SVG of a stored icon value, null when the library has no SVG source or the icon is not in it / not
     * accepted: the caller keeps the icon font for those.
     *
     * @param string $class
     * @return string|null
     */
    public function fromClass(string $class): ?string
    {
        $class = trim((string)preg_replace('/\s+/', ' ', $class));
        if ($class === '' || strlen($class) > 80) {
            return null;
        }
        if (array_key_exists($class, $this->memo)) {
            return $this->memo[$class];
        }

        $library = $this->fonts->libraryOf($class);
        if ($library === null) {
            return $this->memo[$class] = null;
        }
        $glyph = substr($class, (int)strrpos(' ' . $class, ' '));

        if ($library === 'remix') {
            return $this->memo[$class] = $this->remix->get(substr($glyph, strlen(IconFontProvider::REMIX_PREFIX)));
        }
        if (!isset(self::SPRITES[$library])) {
            return $this->memo[$class] = null;
        }

        $key = self::CACHE_PREFIX . md5($this->resources) . '_' . $library . '_' . $glyph;
        $hit = $this->cache->load($key);
        if (is_string($hit) && $hit !== '') {
            return $this->memo[$class] = $hit === self::MISS ? null : $hit;
        }

        $svg = $this->extract($library, $glyph);
        $this->cache->save($svg ?? self::MISS, $key, [], null);
        return $this->memo[$class] = $svg;
    }

    /**
     * Reads the icon out of the library's sprite.
     *
     * @param string $library
     * @param string $glyph
     * @return string|null
     */
    private function extract(string $library, string $glyph): ?string
    {
        $file = $this->resources . '/' . self::SPRITES[$library]['file'];
        if (!is_file($file)) {
            return null;
        }
        $candidates = $this->candidates($library, $glyph);
        $found = [];

        $reader = new \XMLReader();
        $previous = libxml_use_internal_errors(true);
        try {
            // no LIBXML_NOENT, no LIBXML_DTDLOAD: nothing external is ever loaded
            if (!$reader->open($file, null, LIBXML_NONET | LIBXML_NOCDATA)) {
                return null;
            }
            $prefix = self::SPRITES[$library]['prefix'];
            while ($reader->read()) {
                if ($reader->nodeType === \XMLReader::DOC_TYPE) {
                    return null;
                }
                if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'symbol') {
                    continue;
                }
                $id = $prefix . (string)$reader->getAttribute('id');
                if (!in_array($id, $candidates, true)) {
                    continue;
                }
                $found[$id] = $this->symbol($reader);
                if ($id === $glyph || count($found) === count($candidates)) {
                    break;
                }
            }
        } finally {
            $reader->close();
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }

        // the glyph's own symbol first, then an alias with the same codepoint; a refused symbol is not replaced
        foreach ($candidates as $name) {
            if (array_key_exists($name, $found)) {
                return $found[$name];
            }
        }
        return null;
    }

    /**
     * The glyph itself, then (Font Awesome only) the other names the library stylesheet gives the same codepoint.
     *
     * @param string $library
     * @param string $glyph
     * @return string[]
     */
    private function candidates(string $library, string $glyph): array
    {
        $names = [$glyph];
        $lib = IconFontProvider::LIBRARIES[$library];
        $css = (string)@file_get_contents(dirname(__DIR__, 2) . '/view/base/web/' . $lib['file']);
        $scope = preg_quote($lib['scope'], '/');
        if ($css === '' || !preg_match('/\.' . $scope . '\.' . preg_quote($glyph, '/') . '::?before\s*\{content:"([^"]+)"/', $css, $m)) {
            return $names;
        }
        if (preg_match_all('/\.' . $scope . '\.(' . preg_quote($lib['prefix'], '/') . '[a-z0-9-]+)::?before\s*\{content:"'
            . preg_quote($m[1], '/') . '"/', $css, $all)) {
            foreach ($all[1] as $name) {
                if ($name !== $glyph) {
                    $names[] = $name;
                }
            }
        }
        return $names;
    }

    /**
     * Builds the svg of the symbol the reader is on, null unless it holds only plain <path>s.
     *
     * @param \XMLReader $reader Positioned on the <symbol>
     * @return string|null
     */
    private function symbol(\XMLReader $reader): ?string
    {
        $viewBox = (string)$reader->getAttribute('viewBox');
        if (!preg_match(self::VIEW_BOX, $viewBox) || $reader->isEmptyElement) {
            return null;
        }
        $paths = [];
        $depth = $reader->depth;
        while ($reader->read() && $reader->depth > $depth) {
            if ($reader->nodeType !== \XMLReader::ELEMENT) {
                continue;
            }
            $path = $reader->localName === 'path' && count($paths) < self::MAX_PATHS ? $this->path($reader) : null;
            if ($path === null) {
                return null;
            }
            $paths[] = $path;
        }
        if ($paths === []) {
            return null;
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . $viewBox . '" fill="currentColor" '
            . 'aria-hidden="true" focusable="false">' . implode('', $paths) . '</svg>';
    }

    /**
     * One <path>: only d (checked) and fill-rule / clip-rule (evenodd or nonzero) are allowed.
     *
     * @param \XMLReader $reader Positioned on the <path>
     * @return string|null
     */
    private function path(\XMLReader $reader): ?string
    {
        $d = null;
        $rules = '';
        if (!$reader->moveToFirstAttribute()) {
            return null;
        }
        do {
            $name = $reader->localName;
            $value = $reader->value;
            if ($name === 'd' && preg_match(self::PATH_DATA, $value)) {
                $d = $value;
            } elseif (($name === 'fill-rule' || $name === 'clip-rule') && ($value === 'evenodd' || $value === 'nonzero')) {
                $rules .= ' ' . $name . '="' . $value . '"';
            } else {
                $reader->moveToElement();
                return null;
            }
        } while ($reader->moveToNextAttribute());
        $reader->moveToElement();
        return $d === null ? null : '<path' . $rules . ' d="' . $d . '"/>';
    }
}
