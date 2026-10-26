<?php
/**
 * SMCstylus_MainCore – Abstract Help Block.
 *
 * Base block for the Help page every module ships. A module only
 * supplies its manual as data; the shared template turns that into a
 * page with a sticky table of contents.
 *
 * Usage in modules:
 *  extends AbstractHelp
 *  → override getModuleSystemName() to return 'SMCstylus_ModuleName'
 *  → override getDocSections() to return the manual
 *
 * A section is:
 *  ['id' => 'getting-started', 'title' => 'Getting started', 'blocks' => [...]]
 *
 * A block is one of:
 *  ['type' => 'p',     'text'  => string]
 *  ['type' => 'h3',    'text'  => string]
 *  ['type' => 'ul',    'items' => string[]]
 *  ['type' => 'ol',    'items' => string[]]
 *  ['type' => 'code',  'text'  => string]              verbatim, no inline markup
 *  ['type' => 'note',  'text'  => string]              callout, information tone
 *  ['type' => 'warn',  'text'  => string]              callout, caution tone
 *  ['type' => 'table', 'head'  => string[], 'rows' => string[][]]
 *
 * Every text value except 'code' is escaped and then given light inline
 * markup: `backticks` become <code>, **stars** become bold.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

/**
 * Class AbstractHelp
 * @package SMCstylus\MainCore\Block\Adminhtml
 */
abstract class AbstractHelp extends AbstractAbout
{
    /**
     * The manual, in order. See the class docblock for the block shapes.
     *
     * @return array<int, array<string, mixed>>
     */
    abstract public function getDocSections(): array;

    /**
     * Escape a doc string and apply the two inline conventions.
     *
     * Escaping runs first, so a module cannot inject markup through its
     * own text: only the backtick and star pairs we add afterwards can
     * produce tags.
     *
     * @param string $text
     * @return string HTML
     */
    public function inline(string $text): string
    {
        $safe = $this->escapeHtml($text);
        $safe = (string)preg_replace('/`([^`]+)`/', '<code>$1</code>', $safe);

        return (string)preg_replace('/\*\*([^*]+)\*\*/', '<b>$1</b>', $safe);
    }

    /**
     * Back to the About page of the same module, when it has one.
     *
     * @return string|null
     */
    public function getAboutUrl(): ?string
    {
        return null;
    }
}
