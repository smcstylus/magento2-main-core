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
use SMCstylus\MainCore\Model\UrlKey\MagentoTranslitTable;

/**
 * URL key generator.
 *
 * Transliteration order: Magento's own table first (so everything Magento already converts stays the same,
 * e.g. ™ → tm), then PHP intl "Any-Latin; Latin-ASCII" for every letter Magento does not know
 * (ș/ț with comma below, Vietnamese, Cyrillic…). Without intl, a built-in list of Latin letters is used.
 *
 * Usage:
 *   $this->urlKeyGenerator->format('Cămașă Țesută');       // 'camasa-tesuta'
 *   $this->urlKeyGenerator->brokenFormat('Cămașă Țesută'); // 'cama-a-esuta' (stock Magento result)
 */
class UrlKeyGenerator extends AbstractHelper
{
    /**
     * Fallback when intl is missing. Lowercase letters; uppercase forms are derived.
     */
    private const FALLBACK_MAP = [
        'ș' => 's', 'ț' => 't', 'ă' => 'a', 'î' => 'i', 'â' => 'a', 'ş' => 's', 'ţ' => 't',
        'à' => 'a', 'á' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a', 'æ' => 'ae', 'ç' => 'c',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ì' => 'i', 'í' => 'i', 'ï' => 'i',
        'ð' => 'd', 'ñ' => 'n', 'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o',
        'ø' => 'o', 'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ý' => 'y', 'þ' => 'th',
        'ÿ' => 'y', 'ā' => 'a', 'ē' => 'e', 'ī' => 'i', 'ō' => 'o', 'ū' => 'u', 'œ' => 'oe',
        'ǵ' => 'g', 'ķ' => 'k', 'ĺ' => 'l', 'ļ' => 'l', 'ń' => 'n', 'ņ' => 'n', 'ő' => 'o',
        'ŕ' => 'r', 'ŗ' => 'r', 'ś' => 's', 'ť' => 't', 'ų' => 'u', 'ű' => 'u', 'ź' => 'z',
        'ż' => 'z', 'č' => 'c', 'ć' => 'c', 'ď' => 'd', 'ě' => 'e', 'ľ' => 'l', 'ň' => 'n',
        'ř' => 'r', 'š' => 's', 'ž' => 'z', 'đ' => 'd', 'ğ' => 'g', 'ł' => 'l', 'ů' => 'u',
    ];

    private ?\Transliterator $intl = null;
    private bool $intlChecked = false;

    public function __construct(Context $context, private readonly MagentoTranslitTable $magentoTable)
    {
        parent::__construct($context);
    }

    /**
     * Magento's table, then intl (or the fallback list). Case is kept.
     */
    public function transliterate(string $text): string
    {
        $text = strtr($text, $this->magentoTable->table());
        $intl = $this->intl();

        return $intl ? (string)$intl->transliterate($text) : $this->transliterateWithoutIntl($text);
    }

    /**
     * The fallback path, public so it can be checked on servers that do have intl.
     */
    public function transliterateWithoutIntl(string $text): string
    {
        static $map = null;
        if ($map === null) {
            $map = self::FALLBACK_MAP;
            foreach (self::FALLBACK_MAP as $from => $to) {
                $map[mb_strtoupper($from)] = ucfirst($to);
            }
        }

        return strtr($text, $map);
    }

    /**
     * URL key with the exact rules of Magento's TranslitUrl, after correct transliteration.
     */
    public function format(string $text): string
    {
        return $this->slug($this->transliterate($text));
    }

    /**
     * What stock Magento produces (its table only, every other letter becomes a dash).
     */
    public function brokenFormat(string $text): string
    {
        return $this->slug(strtr($text, $this->magentoTable->table()));
    }

    /**
     * Generate URL-safe key from text.
     */
    public function generate(string $text, string $separator = '-'): string
    {
        $key = $this->format(trim($text));

        return $separator === '-' ? $key : str_replace('-', $separator, $key);
    }

    public function isValid(string $key, string $separator = '-'): bool
    {
        if ($key === '') {
            return false;
        }

        return preg_match('/^[a-z0-9' . preg_quote($separator, '/') . ']+$/', $key) === 1;
    }

    /**
     * Generate URL key from text, appending a short hash when shorter than $minLength.
     */
    public function generateWithMinLength(string $text, int $minLength = 3, string $separator = '-'): string
    {
        $key = $this->generate($text, $separator);

        return strlen($key) < $minLength ? $key . $separator . substr(md5($text), 0, 4) : $key;
    }

    public function canGenerate(string $text): bool
    {
        return $this->generate($text) !== '';
    }

    private function slug(string $text): string
    {
        return trim(strtolower((string)preg_replace('#[^0-9a-z]+#i', '-', $text)), '-');
    }

    private function intl(): ?\Transliterator
    {
        if (!$this->intlChecked) {
            $this->intlChecked = true;
            $this->intl = class_exists(\Transliterator::class)
                ? (\Transliterator::create('Any-Latin; Latin-ASCII') ?: null)
                : null;
        }

        return $this->intl;
    }
}
