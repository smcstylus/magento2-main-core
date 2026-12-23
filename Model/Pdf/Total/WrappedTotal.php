<?php
/**
 * Copyright (c) Mihai-Călin SIMION. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

namespace SMCstylus\MainCore\Model\Pdf\Total;

use Magento\Sales\Model\Order\Pdf\Total\DefaultTotal;

/**
 * PDF total whose label wraps onto extra lines when it does not fit on one.
 *
 * The core draws every total label on a single right-aligned line ending at x=475,
 * so a long label (e.g. a discount with a long cart rule label) runs off the page.
 * The amount stays on the last line of the label.
 */
class WrappedTotal extends DefaultTotal
{
    /** Width in points between the page margin (x=25) and the label's right edge (x=475). */
    private const MAX_WIDTH = 450;

    /** Font the core uses for totals (AbstractPdf::_setFontBold). */
    private const FONT = '/lib/internal/GnuFreeFont/FreeSerifBold.ttf';

    /** @var \Zend_Pdf_Resource_Font|null */
    private $font;

    /**
     * @inheritdoc
     */
    public function getTotalsForDisplay()
    {
        $rows = [];
        foreach (parent::getTotalsForDisplay() as $total) {
            $lines = $this->wrap((string)$total['label'], (float)$total['font_size']);
            $last = count($lines) - 1;
            foreach ($lines as $i => $line) {
                $rows[] = ['label' => $line, 'amount' => $i === $last ? $total['amount'] : ''] + $total;
            }
        }
        return $rows;
    }

    /**
     * Splits the label at spaces into lines no wider than MAX_WIDTH.
     *
     * @return string[]
     */
    public function wrap(string $label, float $fontSize): array
    {
        if ($this->width($label, $fontSize) <= self::MAX_WIDTH) {
            return [$label];
        }
        $lines = [];
        $line = '';
        foreach (explode(' ', $label) as $word) {
            $candidate = $line === '' ? $word : $line . ' ' . $word;
            if ($line !== '' && $this->width($candidate, $fontSize) > self::MAX_WIDTH) {
                $lines[] = $line;
                $candidate = $word;
            }
            $line = $candidate;
        }
        $lines[] = $line;
        return $lines;
    }

    /**
     * Same measurement as AbstractPdf::widthForStringUsingFontSize.
     */
    private function width(string $text, float $fontSize): float
    {
        $this->font = $this->font ?? \Zend_Pdf_Font::fontWithPath(BP . self::FONT);
        $utf16 = (string)iconv('UTF-8', 'UTF-16BE//IGNORE', $text);
        $chars = [];
        for ($i = 0, $n = strlen($utf16); $i + 1 < $n; $i += 2) {
            $chars[] = (ord($utf16[$i]) << 8) | ord($utf16[$i + 1]);
        }
        $widths = $this->font->widthsForGlyphs($this->font->glyphNumbersForCharacters($chars));
        return array_sum($widths) / $this->font->getUnitsPerEm() * $fontSize;
    }
}
