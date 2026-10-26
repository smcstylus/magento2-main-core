<?php
/**
 * SMCstylus_MainCore
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;

/**
 * URL Key Generator - Transliterate and generate URL-safe keys
 * Handles special character conversion and URL formatting
 *
 * Usage:
 *   $key = $this->urlKeyGenerator->generate('My Post Title');  // 'my-post-title'
 *   $key = $this->urlKeyGenerator->generate('Ăn Rău Titlul');  // 'an-rau-titlul'
 *   if ($this->urlKeyGenerator->isValid($key)) { ... }
 */
class UrlKeyGenerator extends AbstractHelper
{
    /**
     * Character transliteration map (extended Latin, special chars)
     * Maps accented and special characters to ASCII equivalents
     */
    protected const TRANSLITERATION_MAP = [
        // Romanian
        'ă' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'à' => 'a',
        'Ă' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Á' => 'A', 'À' => 'A',
        'ș' => 's', 'ş' => 's', 'š' => 's', 'Ș' => 'S', 'Ş' => 'S', 'Š' => 'S',
        'ț' => 't', 'ţ' => 't', 'ž' => 'z', 'Ț' => 'T', 'Ţ' => 'T', 'Ž' => 'Z',

        // French
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',

        // Italian
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'Ì' => 'I', 'Í' => 'I', 'Î' => 'I', 'Ï' => 'I',

        // Spanish
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O',

        // Portuguese
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',

        // Polish/German
        'ń' => 'n', 'ñ' => 'n', 'Ń' => 'N', 'Ñ' => 'N',

        // Danish/Swedish
        'ø' => 'o', 'Ø' => 'O', 'æ' => 'ae', 'Æ' => 'AE',

        // German
        'ß' => 'ss',

        // Czech/Slovak
        'č' => 'c', 'ć' => 'c', 'Č' => 'C', 'Ć' => 'C',
        'ď' => 'd', 'Ď' => 'D',
        'ň' => 'n', 'Ň' => 'N',
        'ř' => 'r', 'Ř' => 'R',
        'š' => 's', 'Š' => 'S',
        'ť' => 't', 'Ť' => 'T',
        'ů' => 'u', 'Ů' => 'U',
        'ž' => 'z', 'Ž' => 'Z',

        // Currency/symbols
        '€' => 'eur',
        '£' => 'gbp',
        '¥' => 'yen',
        '©' => 'copyright',
        '®' => 'registered',
        '™' => 'tm',
    ];

    /**
     * Transliterate special characters to ASCII equivalents
     *
     * @param string $text Input text with special characters
     * @return string Transliterated text
     */
    public function transliterate(string $text): string
    {
        return strtr($text, self::TRANSLITERATION_MAP);
    }

    /**
     * Generate URL-safe key from text
     *
     * Process:
     * 1. Transliterate special characters
     * 2. Convert to lowercase
     * 3. Replace spaces and hyphens with separator
     * 4. Remove non-alphanumeric (except separator)
     * 5. Clean up multiple separators
     * 6. Trim separators
     *
     * @param string $text Input text
     * @param string $separator Character to use as separator (default: '-')
     * @return string URL-safe key
     */
    public function generate(string $text, string $separator = '-'): string
    {
        // 1. Transliterate
        $key = $this->transliterate(trim($text));

        // 2. Convert to lowercase
        $key = strtolower($key);

        // 3. Replace spaces with separator
        $key = preg_replace('/\s+/', $separator, $key);

        // 4. Remove non-alphanumeric except separator
        $escapedSeparator = preg_quote($separator, '/');
        $key = preg_replace('/[^a-z0-9' . $escapedSeparator . ']/', $separator, $key);

        // 5. Clean up multiple separators
        $key = preg_replace('/' . $escapedSeparator . '+/', $separator, $key);

        // 6. Trim separators from start/end
        $key = trim($key, $separator);

        return $key;
    }

    /**
     * Validate URL key format
     *
     * @param string $key Key to validate
     * @param string $separator Expected separator
     * @return bool True if key is valid
     */
    public function isValid(string $key, string $separator = '-'): bool
    {
        if (empty($key)) {
            return false;
        }

        $escapedSeparator = preg_quote($separator, '/');

        return preg_match('/^[a-z0-9' . $escapedSeparator . ']+$/', $key) === 1;
    }

    /**
     * Generate URL key from text, ensuring minimum length
     *
     * @param string $text Input text
     * @param int $minLength Minimum key length (will add hash if too short)
     * @param string $separator
     * @return string Generated key
     */
    public function generateWithMinLength(string $text, int $minLength = 3, string $separator = '-'): string
    {
        $key = $this->generate($text, $separator);

        // If too short, append hash of original text for uniqueness
        if (strlen($key) < $minLength) {
            $hash = substr(md5($text), 0, 4);
            $key = $key . $separator . $hash;
        }

        return $key;
    }

    /**
     * Check if text would generate a meaningful URL key
     *
     * @param string $text
     * @return bool True if text can generate valid key
     */
    public function canGenerate(string $text): bool
    {
        $key = $this->generate($text);

        return !empty($key);
    }
}
