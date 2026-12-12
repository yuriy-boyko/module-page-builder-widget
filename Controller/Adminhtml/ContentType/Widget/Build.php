<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\Widget;

use MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\WidgetElementAuthorization;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface as HttpPostActionInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\DataObject;
use Magento\Widget\Model\Widget;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\ObjectManager\ConfigInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Escaper;
use MageOS\PageBuilderWidget\Model\Preview\PreviewOptions;

class Build extends \Magento\Backend\App\Action implements HttpPostActionInterface
{
    use WidgetElementAuthorization;

    public const ADMIN_RESOURCE = 'MageOS_PageBuilderWidget::widget';

    public const SCRIPT_REPLACE_REGEX = '#<script\b[^>]*>.*?</script>#is';

    /**
     * Constructor
     *
     * @param Context $context
     * @param Widget $widget
     * @param JsonFactory $jsonFactory
     * @param ObjectManagerInterface $objectManager
     * @param ConfigInterface $objectManagerConfig
     * @param Escaper $escaper
     */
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
     * Execute
     *
     * Builds the widget directive of the posted widget form (the previews are rendered by the storefront, see
     * Preview)
     *
     * @return ResponseInterface|Json|ResultInterface
     */
    public function execute()
    {
        $request = $this->getRequest();
        if (!$request instanceof HttpRequest) {
            return $this->returnEmptyResult();
        }
        $type = $request->getPost('widget_type');
        if (!$this->isTypeValid($type)) {
            return $this->returnEmptyResult();
        }
        $widgetConfig = $this->widget->getConfigAsObject($type);
        if (!$widgetConfig->getType()) {
            return $this->returnEmptyResult();
        }
        $params = $request->getPost('parameters', []);
        $params = $this->sanitizeWidgetParams(is_array($params) ? $params : [], $widgetConfig);

        return $this->jsonFactory->create()->setData([
            'widgetDeclaration' => $this->widget->getWidgetDeclaration($type, $params, true),
        ]);
    }

    /**
     * The response for a form that gives no widget
     */
    private function returnEmptyResult(): Json
    {
        return $this->jsonFactory->create()->setData(['widgetDeclaration' => null]);
    }

    /**
     * Only the declared parameters of the widget, with valid values
     *
     * @param array<string,mixed> $params
     * @param DataObject $widgetConfig
     * @return array<string, mixed>
     */
    public function sanitizeWidgetParams(array $params, DataObject $widgetConfig): array
    {
        $paramsConfig = $widgetConfig->getData('parameters') ?? [];
        foreach ($params as $key => $value) {
            $paramsConfigKey = $key;
            if (!isset($paramsConfig[$key]) && $key === 'conditions') {
                $paramsConfigKey = 'condition';
            }
            // only declared parameters; never the widget's preview options
            if (!isset($paramsConfig[$paramsConfigKey]) || $key === PreviewOptions::PARAMETER) {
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
                    // a list of values (multiselect) or rows of values (repeatable fields): every string is sanitized
                    $params[$key] = is_array($value)
                        ? $this->sanitizeArrayValue($value)
                        : $this->sanitizeStringValue($value);
                    break;
            }
        }
        return $params;
    }

    /**
     * Every string of a list or of rows sanitized
     *
     * @param array<mixed> $value
     * @return array<mixed>
     */
    private function sanitizeArrayValue(array $value): array
    {
        foreach ($value as $key => $item) {
            $value[$key] = is_array($item) ? $this->sanitizeArrayValue($item) : $this->sanitizeStringValue($item);
        }

        return $value;
    }

    /**
     * Collect the option values a select parameter allows
     *
     * @param DataObject $paramConfig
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
     * @param mixed $value
     * @param list<array<string,mixed>> $options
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
     * Whether the type is a widget declared in widget.xml
     *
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
     * A text parameter without script blocks, escaped for the directive
     *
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
