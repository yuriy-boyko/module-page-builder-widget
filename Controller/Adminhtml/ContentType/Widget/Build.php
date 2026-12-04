<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\Widget;

use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\DataObject;
use Magento\Widget\Model\Widget;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\ObjectManager\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Escaper;

class Build extends \Magento\Backend\App\Action implements HttpPostActionInterface
{
    const ADMIN_RESOURCE = 'Magento_Widget::widget_instance';

    const SCRIPT_REPLACE_REGEX = '#<script\b[^>]*>.*?</script>#is';

    public function __construct(
        protected Context $context,
        protected Widget $widget,
        protected JsonFactory $jsonFactory,
        protected ObjectManagerInterface $objectManager,
        protected ConfigInterface $objectManagerConfig,
        protected Escaper $escaper
    ) {
        parent::__construct($context);
    }

    /**
     * Builds the widget directive of the posted widget form (the previews are rendered by the storefront, see
     * Preview)
     *
     * @return ResponseInterface|Json|ResultInterface
     */
    public function execute()
    {
        $type = $this->getRequest()->getPost('widget_type');
        if (!$this->isTypeValid($type)) {
            return $this->returnEmptyResult();
        }
        $widgetConfig = $this->widget->getConfigAsObject($type);
        if (!$widgetConfig->getType()) {
            return $this->returnEmptyResult();
        }
        $params = $this->getRequest()->getPost('parameters', []);
        // a string like every posted parameter: plugins of getWidgetDeclaration() can be strict about the type
        $params['pagebuilder_widget_directive'] = '1';
        $params = $this->sanitizeWidgetParams($params, $widgetConfig);
        $widgetDeclaration = $this->widget->getWidgetDeclaration($type, $params, true);

        $result = $this->jsonFactory->create();
        $result->setData([
            'widgetDeclaration' => $widgetDeclaration,
            'widgetData' => $widgetDeclaration
        ]);
        return $result;
    }

    /**
     * @return Json
     */
    private function returnEmptyResult(): Json
    {
        $result = $this->jsonFactory->create();
        $result->setData([
            'widgetDeclaration' => null,
            'widgetData' => null
        ]);
        return $result;
    }

    /**
     * @param array $params
     * @param DataObject $widgetConfig
     * @return array
     */
    public function sanitizeWidgetParams(array $params, DataObject $widgetConfig): array
    {
        $paramsConfig = $widgetConfig->getData('parameters') ?? [];
        $paramKeys = array_keys($paramsConfig);
        foreach ($params as $key => $value) {
            if ($key === "pagebuilder_widget_directive") {
                continue;
            }
            if (!in_array($key, $paramKeys)) {
                unset($params[$key]);
            }
            $paramsConfigKey = $key;
            if (!isset($paramsConfig[$key]) && $key === 'conditions') {
                $paramsConfigKey = 'condition';
            }
            if (!isset($paramsConfig[$paramsConfigKey])) {
                unset($params[$key]);
                continue;
            }
            switch ($paramsConfig[$paramsConfigKey]->getType()) {
                case 'select':
                    $options = $this->getSelectOptions($paramsConfig[$paramsConfigKey]);
                    if ($options !== [] && !$this->isAllowedSelectValue($value, $options)) {
                        $params[$key] = $options[0]['value'];
                    }
                    break;
                case 'text':
                    $params[$key] = $this->sanitizeStringValue($value);
                    break;
                default:
                    if (is_array($value)) {
                        foreach ($value as $repeatableItemKey => $repeatableItemData) {
                            if (is_array($repeatableItemData)) {
                                foreach ($repeatableItemData as $repeatableItemDataKey => $repeatableItemDataValue) {
                                    $repeatableItemData[$repeatableItemDataKey] = $this->sanitizeStringValue($repeatableItemDataValue);
                                }
                            }
                            $value[$repeatableItemKey] = $repeatableItemData;
                        }
                        $params[$key] = $value;
                    } else {
                        $params[$key] = $this->sanitizeStringValue($value);
                    }
                    break;
            }
        }
        return $params;
    }

    /**
     * Collect the option values a select parameter allows
     *
     * @return list<array<string, mixed>>
     */
    private function getSelectOptions(DataObject $paramConfig): array
    {
        $values = $paramConfig->getData('values');
        if (!is_array($values) || $values === []) {
            $sourceModel = $paramConfig->getData('source_model');
            $values = $sourceModel ? $this->objectManager->get($sourceModel)->toOptionArray() : [];
        }

        return $this->flattenSelectOptions(is_array($values) ? $values : []);
    }

    /**
     * Flatten option groups, so that a grouped source model cannot yield an array as fallback value
     *
     * @param array<mixed> $values
     * @return list<array<string, mixed>>
     */
    private function flattenSelectOptions(array $values): array
    {
        $options = [];
        foreach ($values as $option) {
            if (!is_array($option) || !array_key_exists('value', $option)) {
                continue;
            }
            if (is_array($option['value'])) {
                // phpcs:ignore Magento2.Performance.ForeachArrayMerge
                $options = array_merge($options, $this->flattenSelectOptions($option['value']));
                continue;
            }
            $options[] = $option;
        }

        return $options;
    }

    /**
     * Whether the posted value is one of the allowed option values
     *
     * @param list<array<string, mixed>> $options
     */
    private function isAllowedSelectValue(mixed $value, array $options): bool
    {
        if (!is_scalar($value)) {
            return false;
        }
        foreach ($options as $option) {
            if ((string)$option['value'] === (string)$value) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param mixed $type
     * @return bool
     */
    public function isTypeValid($type): bool
    {
        if (!is_string($type) || $type === '') {
            return false;
        }

        $classToValidate = $type;
        if (!class_exists($type)) {
            $classToValidate = $this->objectManagerConfig->getInstanceType($type);
        }

        return is_string($classToValidate)
            && class_exists($classToValidate)
            && is_subclass_of($classToValidate, \Magento\Widget\Block\BlockInterface::class);
    }

    /**
     * @param mixed $value
     * @return string
     */
    protected function sanitizeStringValue($value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $stripped = preg_replace(self::SCRIPT_REPLACE_REGEX, '', $value);

        // Escaped once, as Magento escapes values without braces for the directive (its escaping doesn't encode an
        // entity again). Values with braces are url-encoded by Magento instead, and the directive parser url-decodes
        // them: an unescaped quote would end the parameter there.
        return $this->escaper->escapeHtml($stripped ?? '');
    }
}
