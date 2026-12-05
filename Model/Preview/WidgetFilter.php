<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Model\Preview;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Template;
use Magento\Widget\Block\BlockInterface;
use Magento\Widget\Model\Template\Filter;

/**
 * The storefront widget filter, plus the preview options a widget may declare in widget.xml (templates, block,
 * arguments, objects, css, js of its hidden "pagebuilder_preview" parameter, see PreviewOptions). Without them a widget
 * is rendered exactly as on the storefront.
 */
class WidgetFilter extends Filter
{
    /** Stateless; created here so the parent's long constructor doesn't have to be repeated */
    private ?PreviewOptions $previewOptions = null;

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
        $options = $this->getPreviewOptionsReader()->get($config);
        $this->collectAssets($options);

        $previewTemplate = $this->findPreviewTemplate($options['templates'], $config, $params);
        $previewBlock = $options['block'];
        if (!$this->getPreviewOptionsReader()->changesBlock($options)) {
            return parent::generateWidget($construction);
        }

        if (isset($this->_storeId) && !isset($params['store_id'])) {
            $params['store_id'] = $this->_storeId;
        }
        unset($params[PreviewOptions::PARAMETER]);
        $params = $this->applyPreviewBlockArguments($options, $params);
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
     * @param array<string, string> $templates preview template per widget template
     * @param array<string, mixed> $params
     */
    private function findPreviewTemplate(array $templates, DataObject $config, array $params): ?string
    {
        if ($templates === []) {
            return null;
        }
        $template = $params['template'] ?? null;
        if (!is_string($template) || $template === '') {
            $parameters = $config->getData('parameters');
            $default = is_array($parameters) ? ($parameters['template'] ?? null) : null;
            $template = $default instanceof DataObject ? $default->getData('value') : null;
        }
        if (!is_string($template) || $template === '') {
            return null;
        }

        return $templates[$template] ?? null;
    }

    /**
     * @param array{arguments: array<string, mixed>, objects: array<string, string>} $options
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    private function applyPreviewBlockArguments(array $options, array $params): array
    {
        foreach ($options['arguments'] as $key => $value) {
            $params[$key] = $value;
        }
        foreach ($options['objects'] as $key => $class) {
            // the parent's constructor takes no object manager, and the classes are named in widget.xml
            // phpcs:ignore Magento2.Classes.DiscouragedDependencies
            $params[$key] = class_exists($class) || interface_exists($class)
                ? \Magento\Framework\App\ObjectManager::getInstance()->get($class)
                : null;
        }

        return $params;
    }

    /**
     * @param array{css: string, js: string} $options
     */
    private function collectAssets(array $options): void
    {
        if ($options['css'] !== '') {
            $this->previewCss[] = $this->_assetRepo->getUrl($options['css']);
        }
        if ($options['js'] !== '') {
            $this->previewJs[] = $this->_assetRepo->getUrl($this->toAssetId($options['js']));
        }
    }

    private function getPreviewOptionsReader(): PreviewOptions
    {
        return $this->previewOptions ??= new PreviewOptions();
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
