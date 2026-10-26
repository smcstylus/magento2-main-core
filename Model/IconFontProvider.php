<?php
/**
 * SMCstylus_MainCore – Icon Font Provider.
 *
 * Lists every icon class an administrator can put on an icon
 * field, so icons are chosen by sight in the form instead of
 * typed from memory.
 *
 * Two sources:
 *  • Remix Icon, bundled with this module (3200+ icons, one
 *    stylesheet + woff2/woff under view/base/web). Being part of
 *    the module it is available on any theme, and is loaded on
 *    the storefront only when a record actually uses one of its
 *    classes.
 *  • Whatever icon fonts the active theme already loads, so the
 *    site's existing icon set stays usable.
 *
 * Class lists are read from the stylesheets themselves — nothing
 * is hardcoded, so upgrading a font changes the list with it.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\View\Asset\Repository as AssetRepository;

class IconFontProvider
{
    /**
     * Stylesheet bundled with the module, used both on the storefront and
     * for the admin previews.
     */
    public const REMIX_CSS = 'SMCstylus_MainCore::css/remixicon.css';

    /**
     * Prefix identifying a Remix Icon class, used to decide whether the
     * storefront needs the bundled stylesheet at all.
     */
    public const REMIX_PREFIX = 'ri-';

    /**
     * Bundled libraries: stylesheet under view/base/web, scope class ('' for Remix, whose classes are
     * already unique) and glyph prefix. Built by tools/build-scoped-icons.php, see icons/NOTICE.txt.
     */
    public const LIBRARIES = [
        'fa47' => ['label' => 'Font Awesome 4.7', 'file' => 'icons/fa47/smc-fa47.css', 'scope' => 'smc-fa47', 'prefix' => 'fa-'],
        'fa6s' => ['label' => 'Font Awesome 6 Solid', 'file' => 'icons/fa6/smc-fa6-solid.css', 'scope' => 'smc-fa6s', 'prefix' => 'fa-'],
        'fa6r' => ['label' => 'Font Awesome 6 Regular', 'file' => 'icons/fa6/smc-fa6-regular.css', 'scope' => 'smc-fa6r', 'prefix' => 'fa-'],
        'fa6b' => ['label' => 'Font Awesome 6 Brands', 'file' => 'icons/fa6/smc-fa6-brands.css', 'scope' => 'smc-fa6b', 'prefix' => 'fa-'],
        'bi' => ['label' => 'Bootstrap Icons', 'file' => 'icons/bi/smc-bi.css', 'scope' => 'smc-bi', 'prefix' => 'bi-'],
        'remix' => ['label' => 'Remix Icon', 'file' => 'css/remixicon.css', 'scope' => '', 'prefix' => 'ri-'],
    ];

    private const THEME_CONFIG_PATH = 'design/theme/theme_id';

    /**
     * Icon fonts to offer: the bundled one first, then whatever the theme
     * already ships. `base` is the class that carries the font family when
     * the glyph class alone does not.
     *
     * ponytail: stylesheets are parsed per form load (a few ms); wrap in
     * Magento's cache if the form ever feels slow.
     *
     * @var array<int,array{label:string,file:string,module:bool,pattern:string,base:string}>
     */
    private const ICON_FONTS = [
        [
            'label' => 'Remix Icon',
            'file' => self::REMIX_CSS,
            'module' => true,
            'pattern' => '/\.(ri-[a-z0-9-]+):before/',
            'base' => '',
        ],
        [
            // Font Awesome 5 needs its base class: the glyph classes only
            // carry the codepoint, '.fa' carries the font family.
            'label' => 'Font Awesome',
            'file' => 'font-awesome/css/font-awesome.css',
            'module' => false,
            'pattern' => '/\.(fa-[a-z0-9-]+):before/',
            'base' => 'fa',
        ],
        [
            'label' => 'Porto Icons',
            'file' => 'icon-fonts/css/porto-icons.css',
            'module' => false,
            'pattern' => '/\.(porto-icon-[a-z0-9-]+):before/',
            'base' => '',
        ],
        [
            'label' => 'Simple Line Icons',
            'file' => 'simple-line-icons/css/simple-line-icons.css',
            'module' => false,
            'pattern' => '/\.(Simple-Line-Icons-[a-zA-Z0-9-]+):before/',
            'base' => '',
        ],
    ];

    /**
     * @var AssetRepository
     */
    private AssetRepository $assetRepo;

    /**
     * @var ScopeConfigInterface
     */
    private ScopeConfigInterface $scopeConfig;

    /**
     * @var array<int,array{label:string,css:string,classes:array}>|null
     */
    private ?array $cache = null;

    /**
     * Glyph names per bundled library, as keys.
     *
     * @var array<string,array<string,int>>
     */
    private array $glyphs = [];

    /**
     * === SECTION: Constructor
     */
    public function __construct(AssetRepository $assetRepo, ScopeConfigInterface $scopeConfig)
    {
        $this->assetRepo = $assetRepo;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Every icon class the storefront can render, grouped by library, with
     * the stylesheet the admin must load to preview them.
     *
     * @return array<int,array{label:string,css:string,classes:array<int,array{name:string,full:string}>}>
     */
    public function getFontLibraries(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $libraries = [];

        foreach (self::ICON_FONTS as $font) {
            $url = $font['module'] ? $this->moduleUrl($font['file']) : $this->themeUrl($font['file']);
            $source = $font['module'] ? $this->moduleSource($font['file']) : $this->themeSource($font['file']);
            if ($url === null || $source === null) {
                continue;
            }

            $css = (string)file_get_contents($source);
            if ($css === '' || !preg_match_all($font['pattern'], $css, $matches)) {
                continue;
            }

            $names = array_values(array_unique($matches[1]));
            sort($names);

            $classes = [];
            foreach ($names as $name) {
                $base = $this->baseClassFor($font['base'], $name);
                $classes[] = [
                    'name' => $name,
                    'full' => $base !== '' ? $base . ' ' . $name : $name,
                ];
            }

            $libraries[] = [
                'label' => $font['label'],
                'css' => $url,
                'classes' => $classes,
            ];
        }

        return $this->cache = $libraries;
    }

    /**
     * The bundled libraries for the icon browser, compact: the value to store is "<scope> <glyph>" (the glyph alone
     * without a scope), which js/form-widgets builds; ~9,000 glyphs stay ~250 KB in a page.
     *
     * @return array<int,array{id:string,label:string,css:string,scope:string,glyphs:string[]}>
     */
    public function getLibraries(): array
    {
        $out = [];
        foreach (self::LIBRARIES as $id => $lib) {
            $out[] = [
                'id' => $id,
                'label' => $lib['label'],
                'css' => (string)$this->moduleUrl('SMCstylus_MainCore::' . $lib['file']),
                'scope' => $lib['scope'],
                'glyphs' => $this->glyphs($id),
            ];
        }
        return $out;
    }

    /**
     * Glyph classes of one bundled library ("fa-house", "ri-home-line"), sorted; empty for an unknown id.
     *
     * @param string $library
     * @return string[]
     */
    public function glyphs(string $library): array
    {
        return array_keys($this->glyphSet($library));
    }

    /**
     * Bundled library of an icon value, null unless it is exactly "<scope> <glyph>" (Remix: "<glyph>")
     * with a glyph of that library.
     *
     * @param string $value
     * @return string|null
     */
    public function libraryOf(string $value): ?string
    {
        if (!preg_match('/^(?:(smc-[a-z0-9]+) )?([a-z]+-[a-z0-9-]+)$/D', $value, $m)) {
            return null;
        }
        foreach (self::LIBRARIES as $id => $lib) {
            if ($lib['scope'] === $m[1] && str_starts_with($m[2], $lib['prefix'])) {
                return isset($this->glyphSet($id)[$m[2]]) ? $id : null;
            }
        }
        return null;
    }

    /**
     * Stylesheets (asset ids) the given icon values need, each once, in library order; invalid values need none.
     *
     * @param string[] $values
     * @return string[]
     */
    public function cssAssets(array $values): array
    {
        $used = [];
        foreach ($values as $value) {
            $id = $this->libraryOf((string)$value);
            if ($id !== null) {
                $used[$id] = true;
            }
        }
        $out = [];
        foreach (self::LIBRARIES as $id => $lib) {
            if (isset($used[$id])) {
                $out[] = 'SMCstylus_MainCore::' . $lib['file'];
            }
        }
        return $out;
    }

    /**
     * The scoped Font Awesome 4.7 value of a legacy one ("fa fa-cart-plus" or "fa-cart-plus"), null when it is
     * not exactly that form or not a Font Awesome 4.7 glyph.
     *
     * @param string $value
     * @return string|null
     */
    public function fromLegacy(string $value): ?string
    {
        if (!preg_match('/^(?:fa )?(fa-[a-z0-9-]+)$/D', $value, $m) || !isset($this->glyphSet('fa47')[$m[1]])) {
            return null;
        }
        return self::LIBRARIES['fa47']['scope'] . ' ' . $m[1];
    }

    /**
     * Whether an icon value belongs to the bundled Remix Icon set, i.e.
     * whether the storefront has to load the module's stylesheet.
     */
    public function isRemixIcon(string $value): bool
    {
        foreach (preg_split('/\s+/', trim($value)) ?: [] as $class) {
            if (strpos($class, self::REMIX_PREFIX) === 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Font Awesome 5 splits its glyphs across three fonts, each selected by a
     * different base class. Brand glyphs live in 'fab'; everything else in the
     * Free set renders with 'fa'. Picking the wrong base yields a blank box,
     * so brand names are routed explicitly.
     */
    private function baseClassFor(string $base, string $name): string
    {
        if ($base !== 'fa') {
            return $base;
        }

        static $brands = 'facebook|twitter|instagram|linkedin|youtube|pinterest|google|tumblr|skype'
            . '|reddit|telegram|whatsapp|vimeo|flickr|behance|dribbble|snapchat|tiktok|vk|weibo'
            . '|apple|android|windows|amazon|paypal|cc-|stripe|wordpress|yelp|tripadvisor';

        return preg_match('/^fa-(' . $brands . ')/', $name) ? 'fab' : 'fa';
    }

    /**
     * Glyph names of a bundled library as keys, read once from its stylesheet in this module.
     *
     * @param string $library
     * @return array<string,int>
     */
    private function glyphSet(string $library): array
    {
        if (!isset($this->glyphs[$library])) {
            $lib = self::LIBRARIES[$library] ?? null;
            $css = $lib ? (string)@file_get_contents(dirname(__DIR__) . '/view/base/web/' . $lib['file']) : '';
            $scope = $lib && $lib['scope'] !== '' ? '\\.' . preg_quote($lib['scope'], '/') : '';
            $glyph = '\\.(' . preg_quote((string)($lib['prefix'] ?? ''), '/') . '[a-z0-9-]+)::?before\\s*\\{';
            $names = [];
            if ($css !== '' && preg_match_all('/(?:^|[},\s])' . $scope . $glyph . '/', $css, $m)) {
                $names = array_unique($m[1]);
                sort($names);
            }
            $this->glyphs[$library] = array_flip($names);
        }
        return $this->glyphs[$library];
    }

    /**
     * URL of a file shipped by this module (area-independent view/base).
     */
    private function moduleUrl(string $assetId): ?string
    {
        try {
            return $this->assetRepo->createAsset($assetId, ['area' => 'frontend'])->getUrl();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return string|null
     */
    private function moduleSource(string $assetId): ?string
    {
        try {
            $source = $this->assetRepo->createAsset($assetId, ['area' => 'frontend'])->getSourceFile();
            return ($source && is_file($source)) ? $source : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * URL of a file belonging to the active frontend theme.
     *
     * Area and theme are passed explicitly because this also runs in the
     * admin, where the current theme is the backend one.
     */
    private function themeUrl(string $path): ?string
    {
        try {
            $asset = $this->assetRepo->createAsset($path, $this->themeParams());
            $source = $asset->getSourceFile();
            return ($source && is_file($source)) ? $asset->getUrl() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return string|null
     */
    private function themeSource(string $path): ?string
    {
        try {
            $source = $this->assetRepo->createAsset($path, $this->themeParams())->getSourceFile();
            return ($source && is_file($source)) ? $source : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * @return array<string,string>
     */
    private function themeParams(): array
    {
        $params = ['area' => 'frontend'];
        $themeId = (string)$this->scopeConfig->getValue(self::THEME_CONFIG_PATH);
        if ($themeId !== '') {
            $params['themeId'] = $themeId;
        }
        return $params;
    }
}
