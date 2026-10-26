<?php
/**
 * SMCstylus_MainCore – XML check for staging.
 *
 * Checks the XML files of every SMCstylus module: no byte order mark,
 * valid UTF-8, well formed, and valid against the XSD the file declares
 * (Magento urn: schemas resolved from the installation).
 *
 * Runs by itself in developer mode (a staging installation) and never in
 * production; registration.php starts it. A module is
 * checked again only when one of its XML files changes, and only
 * problems are written, to var/log/smcstylus_xml_check.log.
 *
 * Plain PHP with no Magento dependency, since it runs before the
 * application is bootstrapped.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Dev;

use Magento\Framework\Component\ComponentRegistrar;

class XmlCheck
{
    /**
     * Checks the SMCstylus modules whose XML changed since the last check.
     */
    public static function runChanged(string $root): void
    {
        $stateDir = $root . '/var/smcstylus_xml_check';
        if (!is_dir($stateDir) && !@mkdir($stateDir, 0775, true)) {
            return;
        }

        foreach (self::modules() as $module => $dir) {
            $files = self::xmlFiles($dir);
            $signature = md5(implode('|', array_map(static fn (string $f): string => $f . ':' . filemtime($f), $files)));
            $stateFile = $stateDir . '/' . $module;
            if (@file_get_contents($stateFile) === $signature) {
                continue;
            }

            $problems = self::check($dir, $root);
            $lines = array_map(static fn (string $p): string => sprintf('[%s] %s %s', date('c'), $module, $p), $problems);
            $lines[] = sprintf('[%s] %s %d XML files, %d problem(s)', date('c'), $module, count($files), count($problems));
            @file_put_contents($root . '/var/log/smcstylus_xml_check.log', implode(PHP_EOL, $lines) . PHP_EOL, FILE_APPEND);
            @file_put_contents($stateFile, $signature);
        }
    }

    /**
     * Registered SMCstylus modules: name => directory.
     *
     * @return array<string,string>
     */
    public static function modules(): array
    {
        return array_filter(
            (new ComponentRegistrar())->getPaths(ComponentRegistrar::MODULE),
            static fn (string $name): bool => str_starts_with($name, 'SMCstylus_'),
            ARRAY_FILTER_USE_KEY
        );
    }

    /**
     * Problems of one module's XML files, as "path: message".
     *
     * @return string[]
     */
    public static function check(string $moduleDir, string $root): array
    {
        $problems = [];
        // libxml_get_external_entity_loader() exists from PHP 8.2 on.
        $previousLoader = function_exists('libxml_get_external_entity_loader') ? libxml_get_external_entity_loader() : null;
        libxml_set_external_entity_loader(
            static fn ($public, $system) => is_string($system) && str_starts_with($system, 'urn:magento:')
                ? self::urnPath($system, $root)
                : $system
        );
        $previousErrors = libxml_use_internal_errors(true);

        try {
            foreach (self::xmlFiles($moduleDir) as $path) {
                $relative = substr($path, strlen($moduleDir) + 1);
                $raw = (string)file_get_contents($path);
                if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
                    $problems[] = $relative . ': byte order mark';
                }
                if (!mb_check_encoding($raw, 'UTF-8')) {
                    $problems[] = $relative . ': not valid UTF-8';
                }

                $dom = new \DOMDocument();
                libxml_clear_errors();
                if (!$dom->loadXML($raw)) {
                    foreach (libxml_get_errors() as $error) {
                        $problems[] = sprintf('%s: line %d: %s', $relative, $error->line, trim($error->message));
                    }
                    continue;
                }

                $schema = $dom->documentElement->getAttributeNS('http://www.w3.org/2001/XMLSchema-instance', 'noNamespaceSchemaLocation');
                if ($schema === '') {
                    continue;
                }
                $xsd = str_starts_with($schema, 'urn:') ? self::urnPath($schema, $root) : null;
                if ($xsd === null) {
                    $problems[] = $relative . ': schema not found: ' . $schema;
                    continue;
                }
                libxml_clear_errors();
                if (!@$dom->schemaValidate($xsd)) { // an unloadable schema is reported below, not as a PHP warning
                    foreach (libxml_get_errors() as $error) {
                        $problems[] = sprintf('%s: line %d: %s', $relative, $error->line, trim($error->message));
                    }
                }
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrors);
            libxml_set_external_entity_loader($previousLoader);
        }

        return $problems;
    }

    /**
     * File of a urn:magento: schema, or null when it cannot be found.
     */
    public static function urnPath(string $urn, string $root): ?string
    {
        if (preg_match('#^urn:magento:framework(?:-([a-z-]+))?:(.+)$#', $urn, $m)) {
            $path = $root . '/vendor/magento/framework' . ($m[1] !== '' ? '-' . $m[1] : '') . '/' . $m[2];
            return is_file($path) ? $path : null;
        }
        if (preg_match('#^urn:magento:(?:module|setup):([A-Za-z0-9]+_[A-Za-z0-9]+):(.+)$#', $urn, $m)) {
            $dir = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, $m[1]);
            $path = $dir !== null ? $dir . '/' . $m[2] : null;
            return $path !== null && is_file($path) ? $path : null;
        }

        return null;
    }

    /**
     * @return string[]
     */
    private static function xmlFiles(string $dir): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() === 'xml' && !str_contains($file->getPathname(), '/.git/')) {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
