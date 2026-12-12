<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Plugin;

use Magento\Framework\Escaper;
use MageOS\PageBuilderWidget\Model\Preview\PreviewOptions;
use Magento\Widget\Model\Widget;

/**
 * Url-encodes the widget parameter values that Magento's directive parser would change.
 *
 * The parser url-decodes the parameters of a `{{widget}}` directive before it reads them. Magento url-encodes a value
 * only when it contains `{` or `}`, and without HTML-escaping it first, so:
 * - a `%` sequence in any other value is decoded (`100%25` becomes `100%`, a link loses its `%20`);
 * - a `"` in a value with braces ends the value once decoded, and the rest of the directive is lost;
 * - a plugin that replaces getWidgetDeclaration() may change values with a line break (Hyvä Widgets: `"` becomes `'`,
 *   braces are not encoded and `}}` ends the directive).
 *
 * Values with braces, `%` or a line break are HTML-escaped the way Magento escapes every other value, then url-encoded.
 * Magento leaves the encoded value as it is, and the widget receives what it receives for any other value. Used by
 * "Insert Widget" in the editors and by the CMS Widget element.
 *
 * The hidden "pagebuilder_preview" parameter (the widget's stage preview options) is never written to a directive.
 */
class EncodeWidgetDirectiveValues
{
    /**
     * Constructor
     *
     * @param Escaper $escaper
     */
    public function __construct(
        protected Escaper $escaper
    ) {
    }

    /**
     * Encodes the values the directive parser would change
     *
     * @param Widget $subject
     * @param mixed $type
     * @param mixed $params
     * @param mixed $asIs
     * @return array{0: mixed, 1: array<string|int, mixed>, 2: mixed}
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function beforeGetWidgetDeclaration(Widget $subject, $type, $params = [], $asIs = true): array
    {
        if (is_array($params)) {
            unset($params[PreviewOptions::PARAMETER]);
            $params = $this->encode($params);
        }

        return [$type, $params, $asIs];
    }

    /**
     * The parameters with the values the directive parser would change encoded
     *
     * @param array<string|int,mixed> $params
     * @return array<string|int, mixed>
     */
    public function encode(array $params): array
    {
        foreach ($params as $name => $value) {
            if ($name === 'conditions' || !is_string($value) || strpbrk($value, "{}%\r\n") === false) {
                continue;
            }
            // as Magento escapes the other values (no double encoding of existing entities)
            $params[$name] = rawurlencode($this->escaper->escapeHtmlAttr($value, false));
        }

        return $params;
    }
}
