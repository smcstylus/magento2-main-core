<?php
/**
 * SMCstylus_MainCore – sha256 manifest of static files.
 *
 * hashFiles() fingerprints files given relative to pub/static; diff() compares two such manifests.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Model\StaticAsset;

class Manifest
{
    public function __construct(private readonly Locator $locator)
    {
    }

    /**
     * @param string[] $relativePaths
     * @return array<string, array{sha256: string, size: int}> missing or unsafe paths are skipped
     */
    public function hashFiles(array $relativePaths): array
    {
        $out = [];
        foreach ($relativePaths as $rel) {
            $abs = $this->locator->absolute((string)$rel);
            if ($abs !== null && is_file($abs)) {
                $hash = hash_file('sha256', $abs);
                if ($hash !== false) {
                    $out[$rel] = ['sha256' => $hash, 'size' => (int)filesize($abs)];
                }
            }
        }
        return $out;
    }

    /** @return array{changed: string[], missing: string[], extra: string[]} */
    public function diff(array $expected, array $actual): array
    {
        $changed = [];
        foreach ($expected as $path => $info) {
            if (isset($actual[$path]) && $actual[$path] !== $info) {
                $changed[] = $path;
            }
        }
        return [
            'changed' => $changed,
            'missing' => array_values(array_diff(array_keys($expected), array_keys($actual))),
            'extra' => array_values(array_diff(array_keys($actual), array_keys($expected))),
        ];
    }
}
