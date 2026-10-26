<?php
/**
 * SMCstylus_MainCore – JSON Helper.
 *
 * Thin wrapper around json_encode / json_decode with:
 *  • Safe defaults (UTF-8, unescaped slashes & unicode)
 *  • Strict decoding (throws on error) + tolerant variant
 *  • Pretty-print option for logs/exports
 *  • Validation helpers (isJson / tryDecode)
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\Exception\LocalizedException;

class Json
{
    /** Default encode flags: unescape slashes + unicode, preserve fraction precision. */
    public const DEFAULT_ENCODE_FLAGS =
        \JSON_UNESCAPED_SLASHES
        | \JSON_UNESCAPED_UNICODE
        | \JSON_PRESERVE_ZERO_FRACTION;

    /** Pretty-print additive flag (opt-in). */
    public const PRETTY_FLAG = \JSON_PRETTY_PRINT;

    /**
     * Encode data to JSON with safe defaults.
     *
     * @param mixed $data
     * @param bool  $pretty Pretty print output
     * @return string
     * @throws LocalizedException When encoding fails
     */
    public function encode(mixed $data, bool $pretty = false): string
    {
        $flags = self::DEFAULT_ENCODE_FLAGS | ($pretty ? self::PRETTY_FLAG : 0);

        // JSON_THROW_ON_ERROR provides exceptions in recent PHP versions,
        // but we normalize to LocalizedException for Magento consistency.
        try {
            $json = \json_encode($data, $flags | \JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            throw new LocalizedException(__('JSON encode failed: %1', $e->getMessage()));
        }

        // Fallback check (older runtimes without THROW_ON_ERROR)
        if ($json === false) {
            throw new LocalizedException(__('JSON encode failed: %1', \json_last_error_msg()));
        }
        return $json;
    }

    /**
     * Decode JSON string strictly (throws on error).
     *
     * @param string $json
     * @param bool   $assoc Return associative arrays (true) or objects (false)
     * @return mixed
     * @throws LocalizedException When decoding fails
     */
    public function decode(string $json, bool $assoc = true): mixed
    {
        // Always trim leading BOM/whitespace for robustness
        $json = $this->stripBom(trim($json));

        try {
            $data = \json_decode($json, $assoc, 512, \JSON_THROW_ON_ERROR);
        } catch (\Throwable $e) {
            throw new LocalizedException(__('JSON decode failed: %1', $e->getMessage()));
        }

        // Fallback check
        if ($data === null && $json !== 'null' && \json_last_error() !== \JSON_ERROR_NONE) {
            throw new LocalizedException(__('JSON decode failed: %1', \json_last_error_msg()));
        }
        return $data;
    }

    /**
     * Tolerant decode: returns null on any error.
     *
     * @param string $json
     * @param bool   $assoc
     * @return mixed|null
     */
    public function tryDecode(string $json, bool $assoc = true): mixed
    {
        try {
            return $this->decode($json, $assoc);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Validate if string is a well-formed JSON (object/array/value).
     *
     * @param string $json
     * @return bool
     */
    public function isJson(string $json): bool
    {
        if ($json === '') {
            return false;
        }
        try {
            $this->decode($json, true);
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Pretty-print a JSON string (tolerant).
     *
     * @param string $json
     * @return string Pretty JSON or original on failure
     */
    public function pretty(string $json): string
    {
        $data = $this->tryDecode($json, true);
        return $data === null ? $json : $this->encode($data, true);
    }

    /**
     * Remove UTF-8 BOM if present (helps with files saved from some editors).
     *
     * @param string $s
     * @return string
     */
    private function stripBom(string $s): string
    {
        // UTF-8 BOM bytes: 0xEF 0xBB 0xBF
        if (strncmp($s, "\xEF\xBB\xBF", 3) === 0) {
            return substr($s, 3);
        }
        return $s;
    }
}
