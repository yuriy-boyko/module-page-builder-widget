<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Model\Preview;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template;
use Magento\Widget\Block\BlockInterface;
use Magento\Widget\Model\Template\Filter;

/**
 * The storefront widget filter, plus the preview options a widget may declare in widget.xml (previewTemplates,
 * previewBlock, previewBlockArguments, previewCss, previewJs). Without them a widget is rendered exactly as on the
 * storefront.
 */
class WidgetFilter extends Filter
{
    /** @var list<string> */
    private array $previewCss = [];

    /** @var list<string> */
    private array $previewJs = [];

    /**
     * Forgets the assets collected for the previous widget
     */
    public function resetPreviewAssets(): void
    {
        $this->previewCss = [];
        $this->previewJs = [];
    }

    /**
     * @return array{css: list<string>, js: list<string>} asset URLs of the widgets rendered since the last reset
     */
    public function getPreviewAssets(): array
    {
        return ['css' => array_values(array_unique($this->previewCss)), 'js' => array_values(array_unique($this->previewJs))];
    }

    /**
     * @inheritdoc
     */
    public function generateWidget($construction)
    {
        $params = $this->getParameters($construction[2]);
        $type = is_string($params['type'] ?? null) ? $params['type'] : '';
        if ($type === '' || $this->_widget->getWidgetByClassType($type) === null) {
            return parent::generateWidget($construction);
        }
        $config = $this->_widget->getConfigAsObject($type);
        $this->collectAssets($config);

        $previewTemplate = $this->findPreviewTemplate($config, $params);
        $previewBlock = (string)$config->getData('previewBlock');
        if ($previewTemplate === null && $previewBlock === '' && !$config->getData('previewBlockArguments')) {
            return parent::generateWidget($construction);
        }

        if (isset($this->_storeId) && !isset($params['store_id'])) {
            $params['store_id'] = $this->_storeId;
        }
        $params = $this->applyPreviewBlockArguments($config, $params);
        $block = $this->_layout->createBlock($previewBlock !== '' ? $previewBlock : $type, null, ['data' => $params]);
        if (!$block instanceof BlockInterface) {
            return '';
        }
        if ($previewTemplate !== null && $block instanceof Template) {
            $widgetTemplate = $block->getTemplate();
            $block->setTemplate($previewTemplate);
            if (!$block->getTemplateFile()) {
                // a preview template made for another area (older versions rendered previews in the admin)
                $block->setTemplate($widgetTemplate);
            }
        }

        return $block->toHtml();
    }

    /**
     * @param array<string, mixed> $params
     */
    private function findPreviewTemplate(DataObject $config, array $params): ?string
    {
        $templates = (array)$config->getData('previewTemplates');
        if ($templates === []) {
            return null;
        }
        $template = $params['template'] ?? ($config->getData('parameters')['template']['value'] ?? null);
        if (!is_string($template) || $template === '') {
            return null;
        }
        $previewTemplate = $templates[$template] ?? null;

        return is_string($previewTemplate) && $previewTemplate !== '' ? $previewTemplate : null;
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function applyPreviewBlockArguments(DataObject $config, array $params): array
    {
        foreach ((array)$config->getData('previewBlockArguments') as $key => $argument) {
            if (!is_array($argument) || !array_key_exists('value', $argument)) {
                continue;
            }
            if (($argument['type'] ?? '') !== 'object') {
                $params[$key] = $argument['value'];
                continue;
            }
            $class = (string)$argument['value'];
            // the parent's constructor takes no object manager, and the classes are named in widget.xml
            // phpcs:ignore Magento2.Security.Superglobal,Magento2.Classes.DiscouragedDependencies
            $params[$key] = class_exists($class) || interface_exists($class)
                ? \Magento\Framework\App\ObjectManager::getInstance()->get($class)
                : null;
        }

        return $params;
    }

    private function collectAssets(DataObject $config): void
    {
        $css = (string)$config->getData('previewCss');
        if ($css !== '') {
            $this->previewCss[] = $this->_assetRepo->getUrl($css);
        }
        $js = (string)$config->getData('previewJs');
        if ($js !== '') {
            $this->previewJs[] = $this->_assetRepo->getUrl($this->toAssetId($js));
        }
    }

    /**
     * A RequireJS module name (Vendor_Module/js/file, the format of earlier versions) or an asset id
     * (Vendor_Module::js/file.js) as asset id.
     */
    private function toAssetId(string $js): string
    {
        if (!str_contains($js, '::') && preg_match('#^([A-Za-z0-9]+_[A-Za-z0-9]+)/(.+)$#', $js, $matches)) {
            $js = $matches[1] . '::' . $matches[2];
        }

        return str_ends_with($js, '.js') ? $js : $js . '.js';
    }
}
