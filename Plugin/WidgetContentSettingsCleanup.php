<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Plugin;

/**
 * Prepares CMS Widget elements of page and block content for the storefront.
 *
 * - Removes the `content_settings` attribute (the admin preview).
 * - Restores the widget directive as Magento built it: the element stores the directive as the text of its div, so
 *   Page Builder HTML-encodes it once more (`&` becomes `&amp;`), and the CMS filter would pass that extra layer to the
 *   widget (`Tom &amp; Jerry` printed for "Tom & Jerry").
 */
class WidgetContentSettingsCleanup
{
    private const WIDGET_ELEMENT_REGEX = '/(<div[^>]*data-content-type="widget"[^>]*>)([^<]*)(<\/div>)/i';

    /**
     * @param mixed $subject
     * @param string|null $result
     * @return string|null
     */
    public function afterGetContent(
        $subject,
        ?string $result
    ): ?string {
        if ($result === null || $result === '' || stripos($result, 'data-content-type="widget"') === false) {
            return $result;
        }

        $result = (string)preg_replace_callback(
            '/<div[^>]*data-content-type="widget"[^>]*>/i',
            static fn(array $matches): string => (string)preg_replace(
                '/\s*content_settings="[^"]*"/i',
                '',
                $matches[0]
            ),
            $result
        );

        return (string)preg_replace_callback(
            self::WIDGET_ELEMENT_REGEX,
            static fn(array $matches): string => $matches[1] . self::decodeTextNode($matches[2]) . $matches[3],
            $result
        );
    }

    /**
     * Reverses the HTML serialization of a text node (`&amp;`, `&lt;`, `&gt;`, `&quot;`, `&nbsp;`), once.
     */
    private static function decodeTextNode(string $text): string
    {
        if (!str_contains($text, '&')) {
            return $text;
        }

        return str_replace('&nbsp;', "\u{a0}", htmlspecialchars_decode($text, ENT_QUOTES | ENT_HTML5));
    }
}
