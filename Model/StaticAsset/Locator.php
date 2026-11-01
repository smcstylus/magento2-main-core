<?php
/**
 * SMCstylus_MainCore – where the deployed static files are.
 *
 * Reads pub/static through the Magento filesystem: the deployed version, the theme/locale pairs deployed for an area,
 * and a safe absolute path for a path relative to pub/static (null when it would leave pub/static).
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\StaticAsset;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;

class Locator
{
    public function __construct(private readonly Filesystem $filesystem)
    {
    }

    /** Contents of pub/static/deployed_version.txt, '' if missing. */
    public function deployedVersion(): string
    {
        $dir = $this->filesystem->getDirectoryRead(DirectoryList::STATIC_VIEW);
        try {
            return trim($dir->isFile('deployed_version.txt') ? $dir->readFile('deployed_version.txt') : '');
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Deployed theme/locale pairs of an area, e.g. [['theme' => 'Vendor/theme', 'locale' => 'fr_FR']].
     *
     * @return array<int, array{theme: string, locale: string}>
     */
    public function themeLocales(string $area = 'frontend'): array
    {
        if (!preg_match('/^[a-z]+$/', $area)) {
            return [];
        }
        $dir = $this->filesystem->getDirectoryRead(DirectoryList::STATIC_VIEW);
        $out = [];
        try {
            if (!$dir->isDirectory($area)) {
                return [];
            }
            foreach ($dir->read($area) as $vendorPath) {
                foreach ($dir->isDirectory($vendorPath) ? $dir->read($vendorPath) : [] as $themePath) {
                    foreach ($dir->isDirectory($themePath) ? $dir->read($themePath) : [] as $localePath) {
                        if ($dir->isDirectory($localePath) && preg_match('/^[a-z]{2}_[A-Z]{2}$/', basename($localePath))) {
                            $out[] = [
                                'theme' => basename($vendorPath) . '/' . basename($themePath),
                                'locale' => basename($localePath),
                            ];
                        }
                    }
                }
            }
        } catch (\Throwable $e) {
            return $out;
        }
        return $out;
    }

    /** Absolute path inside pub/static, or null for anything that is not a plain relative path staying inside it. */
    public function absolute(string $relative): ?string
    {
        if ($relative === '' || $relative[0] === '/' || $relative[0] === '\\' || str_contains($relative, "\0")
            || str_contains($relative, '://') || preg_match('/^[A-Za-z]:/', $relative)
        ) {
            return null;
        }
        foreach (explode('/', str_replace('\\', '/', $relative)) as $part) {
            if ($part === '..') {
                return null;
            }
        }
        return rtrim($this->filesystem->getDirectoryRead(DirectoryList::STATIC_VIEW)->getAbsolutePath(), '/') . '/'
            . ltrim($relative, '/');
    }
}
