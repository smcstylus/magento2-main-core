<?php
/**
 * SMCstylus_MainCore – PluginFeed (Remote-first)
 *
 * Serves the “Available SMCstylus Modules” registry to the Admin UI and the CLI.
 * Read order:
 *   1) cache var/smcstylus/maincore/plugin_feed.json while younger than 15 min
 *   2) remote JSON (the public repo-status repository, then www.smcstylus.com), saved to the cache
 *   3) the cache of any age (an offline install keeps the last list it downloaded),
 *      unless the bundled copy changed since the cache was written (its hash differs from the one noted
 *      next to the cache) or records a newer SMCstylus_MainCore version (fresh upgrade)
 *   4) the copy bundled in etc/smcstylus_magento_modules.json
 * 3/4 re-save the cache, so the remote is retried at most once per TTL.
 * refresh() (setup:upgrade, cron) does step 2 alone.
 *
 * Accepts BOTH the legacy minimal schema and the new extended schema.
 *
 * ------------------ ✅ Minimal schema (legacy) ------------------
 * [
 *   {
 *     "module": "SMCstylus_SyncStoreImages",
 *     "version": "1.1.0",
 *     "url": "https://github.com/SMCstylus/SyncStoreImages",
 *     "description": "Sync product image roles & per-store gallery overrides."
 *   }
 * ]
 *
 * (Backward compatibility: if `module` is missing but `name` exists,
 *  we will use `name` as module.)
 *
 * ------------------ ✅ Extended schema (recommended) ------------
 * [
 *   {
 *     "vendor": "SMCstylus",
 *     "module": "SMCstylus_SyncStoreImages",
 *     "slug": "sync-store-images",
 *     "title": "Sync Store Images",
 *     "version": "1.1.0",
 *     "release_date": "2025-10-27",              // ISO-8601 (YYYY-MM-DD)
 *     "magento": { "min": "2.4.5", "maxTested": "2.4.7", "edition": ["CE","EE"] },
 *     "php":     { "min": "8.1",   "maxTested": "8.2" },
 *     "requires": ["SMCstylus_MainCore>=1.8.4"],
 *     "urls": {
 *       "repository": "https://github.com/SMCstylus/SyncStoreImages",
 *       "docs": "https://github.com/smcstylus/magento2-sync-store-images#readme",
 *       "changelog": "https://github.com/smcstylus/magento2-sync-store-images/blob/main/CHANGELOG.md"
 *     },
 *     "assets": {
 *       "icon_svg": "https://raw.githubusercontent.com/smcstylus/magento2-main-core/main/view/adminhtml/web/images/smcstylus-m2-tools.svg",
 *       "icon_class": "ri-stack-line"              // optional Remix Icon class for the Modules page
 *     },
 *     "security": {
 *       "checksum_sha256": "b4f0c2...optional...",
 *       "pgp_signature": null
 *     },
 *     "description": "Sync product image roles & per-store gallery overrides."
 *   }
 * ]
 *
 * ------------------ 🔎 Output shape (normalized) ----------------
 * Each entry returned by this model is normalized to:
 * {
 *   module: string,                // required
 *   title: string|null,
 *   vendor: string|null,
 *   slug: string|null,
 *   version: string|null,
 *   release_date: string|null,     // ISO-8601 or null
 *   url: string|null,              // url or urls.repository
 *   description: string|null,
 *   magento: array|null,           // as provided (min/maxTested/edition)
 *   php: array|null,               // as provided (min/maxTested)
 *   requires: string[]|null,
 *   urls: array|null,              // all known links
 *   assets: array|null,            // icons etc.
 *   security: array|null           // checksums etc.
 * }
 *
 * Logging channel: smc_maincore → var/log/smcstylus_maincore.log
 *
 * @author    Mihai-Călin SIMION <smcstylus@gmail.com> | https://www.smcstylus.com
 * @copyright Copyright (c) 2026 Mihai-Călin SIMION
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model;

use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use SMCstylus\MainCore\Helper\FilePathResolver;
use SMCstylus\MainCore\Helper\Http;
use SMCstylus\MainCore\Helper\Json;
use SMCstylus\MainCore\Logger\LoggerManager;

class PluginFeed
{
    /** Remote JSON feeds, tried in this order: the public repo-status repository, then www.smcstylus.com. */
    public const REMOTE_URLS = [
        'https://raw.githubusercontent.com/smcstylus/repo-status/main/magento2/smcstylus_magento_modules.json',
        'https://smcstylus.com/dev/magento/smcstylus_magento_plugins.json',
    ];

    /** assets.icon_class (and a module's composer extra.smcstylus.icon_class): a CSS class list, letters, digits, space, dash and underscore only. */
    public const ICON_CLASS_PATTERN = '/^[a-z0-9][a-z0-9 _-]{0,63}$/D';

    /** Local fallback file (inside this module’s etc/). */
    private const LOCAL_ETC_FILENAME = 'smcstylus_magento_modules.json';

    /** Cache filename under var/smcstylus/maincore/. */
    public const CACHE_FILENAME = 'plugin_feed.json';

    /** Next to the cache: hash of the bundled copy that was in place when the cache was written. */
    private const BUNDLED_MARKER_FILENAME = 'plugin_feed.bundled';

    /** Cache TTL in seconds. */
    private const CACHE_TTL = 900; // 15 minutes

    /** @var \Monolog\Logger */
    private $log;

    /** The list already resolved in this request, so the remote is tried and the stale log written once. */
    private ?array $resolved = null;

    public function __construct(
        private readonly ModuleDirReader   $moduleDirReader,
        private readonly FilePathResolver  $paths,
        private readonly Http              $http,
        private readonly Json              $json,
        LoggerManager                      $loggerManager
    ) {
        $this->log = $loggerManager->get('maincore');
    }

    /**
     * Get available SMCstylus plugins: fresh cache, remote, stale cache, bundled copy.
     *
     * @param bool $forceRefresh If true, bypasses the fresh cache and refetches remote.
     * @return array<int,array<string,mixed>>
     */
    public function getAvailablePlugins(bool $forceRefresh = false): array
    {
        if (!$forceRefresh && $this->resolved !== null) {
            return $this->resolved;
        }

        return $this->resolved = $this->resolve($forceRefresh);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private function resolve(bool $forceRefresh): array
    {
        // 1) Serve from fresh cache if available
        if (!$forceRefresh) {
            $cached = $this->loadFromCache(false);
            if ($cached !== null) {
                $this->log->info('PluginFeed: served from cache', ['count' => \count($cached)]);
                return $cached;
            }
        }

        // 2) Try remote
        $remote = $this->fetchRemote();
        if (!empty($remote)) {
            $this->saveToCache($remote);
            return $remote;
        }

        // 3) Stale cache of any age (the last list this install downloaded), unless the copy bundled
        //    with the module is newer: an upgrade ships a fresher snapshot than a cache written before it.
        // 4) Otherwise the bundled copy. Whichever wins is saved again, so the remote is retried
        //    at most once per TTL instead of on every page view while it is down.
        $stale = $this->loadFromCache(true) ?? [];
        $local = $this->loadLocalFallback();
        if ($stale !== [] && !$this->bundledChanged()
            && version_compare($this->mainCoreVersion($local), $this->mainCoreVersion($stale), '<=')) {
            $this->log->info('PluginFeed: remote unreachable, serving the stale cache', ['count' => \count($stale)]);
            $local = $stale;
        }
        if ($local !== []) {
            $this->saveToCache($local);
            return $local;
        }

        $this->log->warning('PluginFeed: no data available (remote+local failed)');
        return [];
    }

    /**
     * Whether the bundled copy differs from the one noted when the cache was written (a registry-only
     * change keeps the MainCore version, so the version alone cannot tell). No note = changed (the cache predates the note).
     */
    private function bundledChanged(): bool
    {
        try {
            $file = $this->bundledFile();
            $marker = $this->paths->resolve(self::BUNDLED_MARKER_FILENAME, 'maincore');
            if (!is_file($file)) {
                return false;
            }

            // no note: a cache written before the note existed, of unknown origin, so the bundled copy wins once
            return !is_file($marker) || trim((string)@file_get_contents($marker)) !== md5_file($file);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Path of the registry copy bundled in this module's etc/.
     */
    private function bundledFile(): string
    {
        $etcDir = rtrim($this->moduleDirReader->getModuleDir(Dir::MODULE_ETC_DIR, 'SMCstylus_MainCore'), DIRECTORY_SEPARATOR);

        return $etcDir . DIRECTORY_SEPARATOR . self::LOCAL_ETC_FILENAME;
    }

    /**
     * The SMCstylus_MainCore version recorded in a list ('0' when absent). The bundled snapshot is
     * bumped at every release, so it tells which of two lists is the newer one.
     *
     * @param array<int,array<string,mixed>> $list
     */
    private function mainCoreVersion(array $list): string
    {
        foreach ($list as $entry) {
            if (($entry['module'] ?? null) === 'SMCstylus_MainCore') {
                return (string)($entry['version'] ?? '0');
            }
        }
        return '0';
    }

    /**
     * Download the registry and save it to the cache (setup:upgrade, cron).
     *
     * @return bool True when a remote feed was fetched and cached.
     */
    public function refresh(): bool
    {
        try {
            $remote = $this->fetchRemote();
            if (empty($remote)) {
                return false;
            }
            $this->saveToCache($remote);
            return true;
        } catch (\Throwable $e) {
            $this->log->warning('PluginFeed: refresh failed', ['error' => $e->getMessage()]);
            return false;
        }
    }

    /**
     * Attempt to fetch and validate the remote feed.
     *
     * @return array<int,array<string,mixed>>
     */
    private function fetchRemote(): array
    {
        foreach (self::REMOTE_URLS as $url) {
            try {
                $this->log->info('PluginFeed: fetching remote feed', ['url' => $url]);
                // headers, timeout in seconds, no retry: at most 7 s per URL, also under setup:upgrade
                $resp = $this->http->get($url, [], 7, 0);

                if (($resp['status'] ?? 0) !== 200) {
                    $this->log->warning('PluginFeed: remote HTTP status not OK', ['url' => $url, 'status' => $resp['status'] ?? null]);
                    continue;
                }

                $validated = $this->validateFeed($this->json->tryDecode((string)($resp['body'] ?? ''), true));
                if ($validated) {
                    $this->log->info('PluginFeed: remote feed ok', ['url' => $url, 'count' => \count($validated)]);
                    return $validated;
                }
                $this->log->warning('PluginFeed: remote feed empty or invalid', ['url' => $url]);
            } catch (\Throwable $e) {
                $this->log->error('PluginFeed: remote fetch failed', ['url' => $url, 'error' => $e->getMessage()]);
            }
        }

        return [];
    }

    /**
     * Load local etc/smcstylus_plugins.json fallback bundled with this module.
     *
     * @return array<int,array<string,mixed>>
     */
    private function loadLocalFallback(): array
    {
        try {
            $file = $this->bundledFile();

            if (!is_file($file)) {
                $this->log->warning('PluginFeed: local fallback not found', ['path' => $file]);
                return [];
            }

            $raw  = (string)file_get_contents($file);
            $data = $this->json->tryDecode($raw, true);
            $validated = $this->validateFeed($data);

            $this->log->info('PluginFeed: using local fallback', ['count' => \count($validated)]);
            return $validated;
        } catch (\Throwable $e) {
            $this->log->error('PluginFeed: local fallback failed', ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Validate and normalize the feed structure (supports minimal + extended schemas).
     *
     * @param mixed $data
     * @return array<int,array<string,mixed>>
     */
    private function validateFeed(mixed $data): array
    {
        if (!\is_array($data)) {
            return [];
        }

        $out = [];
        foreach ($data as $idx => $row) {
            if (!\is_array($row)) {
                $this->log->warning('PluginFeed: row is not object', ['index' => $idx]);
                continue;
            }

            // --- Accept both `module` and legacy `name` as the identifier.
            $module = $this->pickString($row, ['module', 'name']);
            if ($module === '') {
                $this->log->warning('PluginFeed: invalid entry (missing module/name)', ['index' => $idx, 'row' => $row]);
                continue;
            }

            // Common fields
            $vendor       = $this->pickString($row, ['vendor']);
            $slug         = $this->pickString($row, ['slug']);
            $title        = $this->pickString($row, ['title']); // human title (optional)
            $version      = $this->pickString($row, ['version']);
            $description  = $this->pickString($row, ['description']);

            // URL: prefer extended urls.repository, then top-level url
            $urls         = $this->pickArray($row, ['urls']);
            $urlPrimary   = $this->pickString($urls ?? [], ['repository']); // repository is the most useful
            if ($urlPrimary === '') {
                $urlPrimary = $this->pickString($row, ['url']);
            }

            // Optional sections (pass-through if arrays)
            $magento   = $this->pickAssocArray($row, ['magento']);
            $php       = $this->pickAssocArray($row, ['php']);
            $assets    = $this->pickAssocArray($row, ['assets']);
            $security  = $this->pickAssocArray($row, ['security']);

            // assets.icon_class: optional CSS class list; dropped when not a plain class list
            if (isset($assets['icon_class'])) {
                $icon = \is_string($assets['icon_class']) ? trim($assets['icon_class']) : '';
                if (preg_match(self::ICON_CLASS_PATTERN, $icon) === 1) {
                    $assets['icon_class'] = $icon;
                } else {
                    unset($assets['icon_class']);
                    $this->log->warning('PluginFeed: invalid assets.icon_class dropped', ['module' => $module]);
                }
            }

            // requires: array of strings (normalize)
            $requires = [];
            if (isset($row['requires']) && \is_array($row['requires'])) {
                foreach ($row['requires'] as $req) {
                    if (\is_string($req) && $req !== '') {
                        $requires[] = $req;
                    }
                }
            }

            // release_date: ISO-8601 – keep only YYYY-MM-DD if valid
            $release = $this->pickString($row, ['release_date']);
            if ($release !== '') {
                $release = $this->normalizeIsoDate($release) ?? null;
            } else {
                $release = null;
            }

            $license  = $this->pickString($row, ['license']);
            // Compose normalized payload
            $out[] = [
                'module'       => $module,
                'title'        => $title !== '' ? $title : null,
                'vendor'       => $vendor !== '' ? $vendor : null,
                'slug'         => $slug !== '' ? $slug : null,
                'version'      => $version !== '' ? $version : null,
                'release_date' => $release,
                'url'          => $urlPrimary !== '' ? $urlPrimary : null,
                'description'  => $description !== '' ? $description : null,
                'magento'      => $magento,
                'php'          => $php,
                'requires'     => !empty($requires) ? $requires : null,
                'urls'         => $urls ?: null,
                'assets'       => $assets,
                'security'     => $security,
                'license'      => $license,
            ];
        }

        return $out;
    }

    /**
     * Load the cache; null when missing, unreadable or (unless $allowStale) older than the TTL.
     *
     * @return array<int,array<string,mixed>>|null
     */
    private function loadFromCache(bool $allowStale): ?array
    {
        try {
            $path = $this->paths->resolve(self::CACHE_FILENAME, 'maincore');
            if (!is_file($path)) {
                return null;
            }
            $age = \time() - (int)@filemtime($path);
            if (!$allowStale && $age > self::CACHE_TTL) {
                return null;
            }
            $raw  = (string)@file_get_contents($path);
            $data = $this->json->tryDecode($raw, true);
            return $this->validateFeed($data);
        } catch (\Throwable $e) {
            // never break admin UI due to cache issues
            $this->log->warning('PluginFeed: loadFromCache failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Persist the feed JSON to cache (best effort).
     *
     * @param array<int,array<string,mixed>> $plugins
     * @return void
     */
    private function saveToCache(array $plugins): void
    {
        try {
            $payload = $this->json->encode($plugins, true);
            $this->paths->putContents(self::CACHE_FILENAME, $payload, 'maincore');
            $bundled = $this->bundledFile();
            if (is_file($bundled)) {
                $this->paths->putContents(self::BUNDLED_MARKER_FILENAME, (string)md5_file($bundled), 'maincore');
            }
        } catch (\Throwable $e) {
            // best effort – ignore errors, log for diagnosis
            $this->log->warning('PluginFeed: saveToCache failed', ['error' => $e->getMessage()]);
        }
    }

    // ------------------------------------------------------------
    // Helpers (safe pickers + date normalization)
    // ------------------------------------------------------------

    /**
     * Pick first non-empty string value from the given keys.
     *
     * @param array $row
     * @param array $keys
     * @return string
     */
    private function pickString(array $row, array $keys): string
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && \is_string($row[$k])) {
                $v = trim($row[$k]);
                if ($v !== '') {
                    return $v;
                }
            }
        }
        return '';
    }

    /**
     * Pick a nested array (associative or mixed) if present.
     *
     * @param array $row
     * @param array $keys
     * @return array<mixed>|null
     */
    private function pickArray(array $row, array $keys): ?array
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && \is_array($row[$k])) {
                return $row[$k];
            }
        }
        return null;
    }

    /**
     * Pick a nested associative array if present; otherwise null.
     *
     * @param array $row
     * @param array $keys
     * @return array<string,mixed>|null
     */
    private function pickAssocArray(array $row, array $keys): ?array
    {
        $a = $this->pickArray($row, $keys);
        return (\is_array($a) && $this->isAssoc($a)) ? $a : null;
        // If it's not associative, we return null to avoid confusing the UI.
    }

    /**
     * ISO date normalizer: accepts strings and returns YYYY-MM-DD or null.
     *
     * @param string $date
     * @return string|null
     */
    private function normalizeIsoDate(string $date): ?string
    {
        $date = trim($date);
        // Accept "YYYY-MM-DD" or "YYYY.MM.DD" and normalize to dash
        if (preg_match('/^\d{4}[-.]\d{2}[-.]\d{2}$/', $date) === 1) {
            $date = str_replace('.', '-', $date);
            // Basic validity check via strtotime
            $ts = strtotime($date);
            if ($ts !== false) {
                return date('Y-m-d', $ts);
            }
        }
        return null;
    }

    /**
     * Check if array is associative.
     *
     * @param array $arr
     * @return bool
     */
    private function isAssoc(array $arr): bool
    {
        if ($arr === []) {
            return true;
        }
        return array_keys($arr) !== range(0, count($arr) - 1);
    }
}
