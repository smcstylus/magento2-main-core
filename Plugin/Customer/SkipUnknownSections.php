<?php
/**
 * SMCstylus_MainCore – Answers unknown customer-data sections with an empty section.
 *
 * Browsers keep every section they ever received in localStorage and ask for it again
 * when it expires. After a module that provided a section is removed, core answers the
 * whole request with a 400 ("section source isn't supported"), so the known sections
 * (cart, customer, ...) asked in the same request fail too. Here the unknown names are
 * left out of the core call and returned as an empty section with a data_id, so the
 * browser stores it and stops asking. A request for all sections is left untouched.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Plugin\Customer;

use Magento\Customer\CustomerData\SectionPoolInterface;

class SkipUnknownSections
{
    /**
     * @param SectionPoolInterface $subject
     * @param callable $proceed
     * @param array|null $sectionNames
     * @param bool $forceNewTimestamp
     * @return array
     */
    public function aroundGetSectionsData(
        SectionPoolInterface $subject,
        callable $proceed,
        ?array $sectionNames = null,
        $forceNewTimestamp = false
    ) {
        if (!$sectionNames) {
            return $proceed($sectionNames, $forceNewTimestamp);
        }
        $known = array_values(array_intersect($sectionNames, $subject->getSectionNames()));
        // An empty list would mean "all sections" in core, so it is never passed on.
        $data = $known ? $proceed($known, $forceNewTimestamp) : [];
        $result = [];
        foreach ($sectionNames as $name) {
            $result[$name] = $data[$name] ?? ['data_id' => time()];
        }
        return $result;
    }
}
