<?php
/**
 * SMCstylus_MainCore – Abstract About Block.
 *
 * Base block for About/Help pages across all SMCstylus modules.
 * Provides common functionality: module version detection, support URLs,
 * documentation links.
 *
 * Responsibilities:
 *  • Detect module version from composer.json or module.xml
 *  • Provide standard support/documentation URLs
 *  • Allow per-module URL overrides via abstract getters
 *
 * Usage in modules:
 *  extends AbstractAbout
 *  → override getModuleSystemName() to return 'SMCstylus_ModuleName'
 *  → optionally override getDocUrl() for module-specific docs
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use SMCstylus\MainCore\Helper\ModuleMeta;
use SMCstylus\MainCore\Model\PluginFeed;

/**
 * Class AbstractAbout
 * @package SMCstylus\MainCore\Block\Adminhtml
 */
abstract class AbstractAbout extends Template
{
    /** Where support and documentation live while smcstylus.com has no site. */
    protected const GITHUB_URL = 'https://github.com/smcstylus';

    /**
     * @var ModuleMeta
     */
    protected ModuleMeta $moduleMeta;

    /**
     * @var PluginFeed
     */
    protected PluginFeed $pluginFeed;

    /**
     * Cached catalogue entry for this module.
     *
     * @var array<string, mixed>|null
     */
    private ?array $catalogueEntry = null;

    /**
     * Constructor
     *
     * @param Context $context
     * @param ModuleMeta $moduleMeta
     * @param PluginFeed $pluginFeed
     * @param array $data
     */
    public function __construct(
        Context $context,
        ModuleMeta $moduleMeta,
        PluginFeed $pluginFeed,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->moduleMeta = $moduleMeta;
        $this->pluginFeed = $pluginFeed;
    }

    /**
     * Get module system name (e.g., 'SMCstylus_Blog')
     * Must be overridden in each module's block
     *
     * @return string
     */
    abstract public function getModuleSystemName(): string;

    /**
     * Get module version from composer.json or module.xml
     *
     * @return string
     */
    public function getModuleVersion(): string
    {
        $moduleName = $this->getModuleSystemName();
        $info = $this->moduleMeta->getModuleInfo($moduleName);

        return (string)($info['version_effective'] ?? $info['version'] ?? '1.0.0');
    }

    /**
     * Get documentation URL
     * Override in subclasses for module-specific documentation
     *
     * @return string
     */
    public function getDocUrl(): string
    {
        $docs = $this->getCatalogueEntry()['urls']['docs'] ?? null;
        if ($docs) {
            return (string)$docs;
        }
        $repo = $this->getRepositoryUrl();

        return $repo ? $repo . '#readme' : self::GITHUB_URL;
    }

    /**
     * Get support URL
     *
     * @return string
     */
    public function getSupportUrl(): string
    {
        $repo = $this->getRepositoryUrl();

        return $repo ? rtrim($repo, '/') . '/issues' : self::GITHUB_URL;
    }

    /**
     * Get homepage URL
     *
     * @return string
     */
    public function getHomepageUrl(): string
    {
        return $this->getRepositoryUrl() ?: self::GITHUB_URL;
    }

    /**
     * === SECTION: catalogue entry
     *
     * Everything the module catalogue already knows about this module: title,
     * description, licence, platform ranges, dependency floor and URLs. A
     * module only has to describe what the catalogue cannot know, which is the
     * feature list and the setup steps below.
     *
     * @return array<string, mixed>
     */
    public function getCatalogueEntry(): array
    {
        if ($this->catalogueEntry === null) {
            $this->catalogueEntry = [];
            foreach ($this->pluginFeed->getAvailablePlugins() as $entry) {
                if (($entry['module'] ?? null) === $this->getModuleSystemName()) {
                    $this->catalogueEntry = $entry;
                    break;
                }
            }
        }

        return $this->catalogueEntry;
    }

    /**
     * Human readable module name, falling back to the system name.
     *
     * @return string
     */
    public function getModuleTitle(): string
    {
        $entry = $this->getCatalogueEntry();

        return (string)($entry['title'] ?? $this->moduleMeta->humanTitle($this->getModuleSystemName()));
    }

    /**
     * One sentence describing what the module is for.
     *
     * @return string
     */
    public function getSummary(): string
    {
        return (string)($this->getCatalogueEntry()['description'] ?? '');
    }

    /**
     * Remix Icon class shown next to the module name. Override per module.
     *
     * @return string
     */
    public function getIconClass(): string
    {
        return 'ri-puzzle-line';
    }

    /**
     * Link to the module configuration section, when it has one.
     *
     * @return string|null
     */
    public function getConfigUrl(): ?string
    {
        return null;
    }

    /**
     * Feature list, grouped. Each group is
     * ['label' => string, 'items' => [['icon' => string, 'title' => string, 'text' => string], ...]]
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCapabilityGroups(): array
    {
        return [];
    }

    /**
     * Ordered setup steps, each
     * ['title' => string, 'text' => string, 'url' => ?string, 'link' => ?string]
     *
     * @return array<int, array<string, mixed>>
     */
    public function getSetupSteps(): array
    {
        return [];
    }

    /**
     * Label and value pairs for the technical block.
     *
     * @return array<string, string>
     */
    public function getSpecRows(): array
    {
        // a module the registry does not list yet reads its own composer.json (extra.smcstylus)
        $entry = $this->getCatalogueEntry() ?: $this->moduleMeta->getComposerMeta($this->getModuleSystemName());
        $magento = $entry['magento'] ?? [];
        $php = $entry['php'] ?? [];
        $requires = $entry['requires'] ?? [];

        $range = static function (array $bounds): string {
            $min = (string)($bounds['min'] ?? '');
            $max = (string)($bounds['maxTested'] ?? '');
            if ($min === '') {
                return '';
            }

            return $max === '' ? $min . ' or newer' : $min . ' or newer, tested to ' . $max;
        };

        $rows = [
            (string)__('Module') => $this->getModuleSystemName(),
            (string)__('Version') => $this->getModuleVersion(),
            (string)__('Licence') => (string)($entry['license'] ?? ''),
            (string)__('Requires') => str_replace('>=', ' ', (string)reset($requires)) ?: (string)__('Nothing beyond Magento'),
            (string)__('Magento') => $range((array)$magento),
            (string)__('PHP') => $range((array)$php),
        ];

        if (($entry['release_date'] ?? '') !== '') {
            $rows[(string)__('Released')] = (string)$entry['release_date'];
        }

        return array_filter($rows, static fn ($value) => (string)$value !== '');
    }

    /**
     * Repository URL from the catalogue.
     *
     * @return string|null
     */
    public function getRepositoryUrl(): ?string
    {
        return $this->getCatalogueEntry()['urls']['repository'] ?? null;
    }

    /**
     * Changelog URL from the catalogue.
     *
     * @return string|null
     */
    public function getChangelogUrl(): ?string
    {
        return $this->getCatalogueEntry()['urls']['changelog'] ?? null;
    }

    /**
     * Help page URL for this module, when the module ships one.
     *
     * @return string|null
     */
    public function getHelpUrl(): ?string
    {
        return null;
    }

    /**
     * People behind the modules, shown on every About page.
     *
     * @return array<int, array<string, string>>
     */
    public function getAuthors(): array
    {
        return [
            ['name' => 'Mihai Calin Simion', 'url' => 'mailto:simion.mihai.calin@gmail.com', 'label' => 'simion.mihai.calin@gmail.com'],
            ['name' => (string)__('SMCstylus Dev Team'), 'url' => 'https://www.smcstylus.com/', 'label' => 'www.smcstylus.com'],
            ['name' => (string)__('Repositories'), 'url' => self::GITHUB_URL, 'label' => 'github.com/smcstylus'],
        ];
    }
}
