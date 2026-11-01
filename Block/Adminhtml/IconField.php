<?php
/**
 * SMCstylus_MainCore – Reusable icon picker field.
 *
 * One admin form field that lets the editor choose how an icon looks: a library icon (Remix) with a color,
 * a custom SVG with a color, or an uploaded / generated PNG, JPG or WebP image. A host template renders it with
 * the layout block or createBlock(), then calls the setters:
 *
 *   setFieldPrefix('')        input names are kind, remix, color, svg, image, generated, use_image
 *   setFieldPrefix('picture') input names are picture[kind], picture[remix], … picture[image]
 *   setValues([...])          kind, remix, color, svg, image_url, remix_svg
 *   setLibraries(['remix'])   icon libraries the browser offers (default Remix only)
 *   setAllowSvg(bool), setAllowUpload(bool)   which kinds are offered next to the library icon
 *
 * The field does not create the <form>. The form must be multipart (enctype="multipart/form-data"): the image
 * travels as the file input named "image" (also when drawn by "Generate PNG"). A custom SVG arrives as text in
 * "svg" and is cleaned by the host with Model\Icon\IconMarkup::customSvg().
 *
 * Hosts decide from kind / use_image, never from the presence of an uploaded file: after Generate PNG, switching
 * back to Library icon or SVG keeps the file in the input. Picking another icon, changing the color or loading
 * another SVG empties a generated file again (generated returns to 0).
 *
 * Limits: the libraries are Remix-only in practice (Generate PNG fetches the SVG through smcmaincore/icon/svg, which
 * serves Remix names); Generate PNG draws a 128 x 128 PNG. The field needs a plain multipart <form> rendered by a
 * template: it is not a UI-component form field (a ui_component form would not post its file input).
 * With a single allowed kind the kind radios are hidden.
 *
 * @author    Mihai Calin Simion <simion.mihai.calin@gmail.com> | https://smcstylus.com
 * @copyright Copyright (c) 2026 Mihai Calin Simion
 * @license   MIT, see the LICENSE file
 * @link      https://github.com/smcstylus/magento2-main-core
 */

declare(strict_types=1);

namespace SMCstylus\MainCore\Block\Adminhtml;

use Magento\Backend\Block\Template\Context;
use Magento\Framework\Serialize\Serializer\Json;
use SMCstylus\MainCore\Model\IconFontProvider;

class IconField extends FormWidgets
{
    /** @var string */
    protected $_template = 'SMCstylus_MainCore::icon/field.phtml';

    /** @var IconFontProvider */
    private IconFontProvider $libraryProvider;

    /** @var string */
    private string $prefix = '';

    /** @var string[] */
    private array $libraryIds = ['remix'];

    /** @var bool */
    private bool $allowUpload = true;

    /** @var bool */
    private bool $allowSvg = true;

    /** @var array<string,mixed> */
    private array $values = [];

    public function __construct(
        Context $context,
        Json $json,
        IconFontProvider $iconProvider,
        array $data = []
    ) {
        parent::__construct($context, $json, $iconProvider, $data);
        $this->libraryProvider = $iconProvider;
    }

    /**
     * @param string $prefix '' for plain input names, else names become prefix[name]
     * @return $this
     */
    public function setFieldPrefix(string $prefix): self
    {
        $this->prefix = $prefix;
        return $this;
    }

    /**
     * @param array<string,mixed> $values kind, remix, color, svg, image_url, remix_svg (the SVG of remix)
     * @return $this
     */
    public function setValues(array $values): self
    {
        $this->values = $values;
        return $this;
    }

    /**
     * @param string[] $ids library ids, e.g. ['remix']
     * @return $this
     */
    public function setLibraries(array $ids): self
    {
        $this->libraryIds = array_values(array_map('strval', $ids));
        return $this;
    }

    /**
     * @return $this
     */
    public function setAllowUpload(bool $allow): self
    {
        $this->allowUpload = $allow;
        return $this;
    }

    /**
     * @return $this
     */
    public function setAllowSvg(bool $allow): self
    {
        $this->allowSvg = $allow;
        return $this;
    }

    /**
     * Name of one input: "kind" without a prefix, "prefix[kind]" with one.
     */
    public function getInputName(string $name): string
    {
        return $this->prefix === '' ? $name : $this->prefix . '[' . $name . ']';
    }

    /**
     * Kinds the editor can choose, value => label. The library icon is always there.
     *
     * @return array<string,string>
     */
    public function getKinds(): array
    {
        $kinds = ['icon' => (string)__('Library icon')];
        if ($this->allowSvg) {
            $kinds['svg'] = (string)__('SVG');
        }
        if ($this->allowUpload) {
            $kinds['image'] = (string)__('Image');
        }
        return $kinds;
    }

    public function isUploadAllowed(): bool
    {
        return $this->allowUpload;
    }

    public function isSvgAllowed(): bool
    {
        return $this->allowSvg;
    }

    /**
     * Current value of one key, with the defaults of an empty field.
     *
     * @return mixed
     */
    public function getValue(string $key)
    {
        $defaults = ['kind' => 'icon', 'remix' => '', 'color' => '#6b7280', 'svg' => '', 'image_url' => '', 'remix_svg' => ''];
        $value = $this->values[$key] ?? $defaults[$key] ?? '';
        if ($key === 'kind' && !isset($this->getKinds()[$value])) {
            return 'icon';
        }
        return $value === null ? '' : $value;
    }

    /**
     * Icon libraries for the browser: the bundled ones whose id is wanted.
     *
     * @return array<int,array<string,mixed>>
     */
    public function getLibraryList(): array
    {
        return array_values(array_filter(
            $this->libraryProvider->getLibraries(),
            fn(array $lib): bool => in_array($lib['id'], $this->libraryIds, true)
        ));
    }

    /**
     * Config of js/icon-field.js: the icon browser config of FormWidgets, narrowed to the wanted libraries.
     */
    public function getFieldConfigJson(): string
    {
        $config = json_decode($this->getJsConfigJson(), true) ?: [];
        unset($config['attributes'], $config['directive']);
        $config['fontLibraries'] = $this->getLibraryList();
        $config['svgUrl'] = $this->getUrl('smcmaincore/icon/svg');
        $config['imageUrl'] = (string)$this->getValue('image_url');
        $config['remixSvg'] = (string)$this->getValue('remix_svg');
        $config['labels'] = [
            'generate' => (string)__('Generate PNG'),
            'generating' => (string)__('Generating…'),
            'pngFailed' => (string)__('The PNG could not be drawn in this browser.'),
            'svgTooBig' => (string)__('The SVG file is larger than 64 KB.'),
            'svgUnreadable' => (string)__('The SVG file could not be read.'),
            'iconUnavailable' => (string)__('The icon could not be loaded.'),
        ];

        return (string)json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }
}
