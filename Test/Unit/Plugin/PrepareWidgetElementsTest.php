<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit\Plugin;

use MageOS\PageBuilderWidget\Plugin\PrepareWidgetElements;
use PHPUnit\Framework\TestCase;

class PrepareWidgetElementsTest extends TestCase
{
    /**
     * Clean
     *
     * @param string|null $content
     */
    private function clean(?string $content): ?string
    {
        return (new PrepareWidgetElements())->afterGetContent(null, $content);
    }

    /**
     * Test preview is removed and the directive is restored
     */
    public function testPreviewIsRemovedAndTheDirectiveIsRestored(): void
    {
        $stored = '<div data-content-type="widget" data-appearance="default" content_settings="{&quot;preview&quot;:1}"'
            . ' class="bypass-html-filter">'
            . '{{widget type="X" title="Tom &amp;amp; Jerry &amp;quot;q&amp;quot; &amp;lt;b&amp;gt;"}}</div>';

        $this->assertSame(
            '<div data-content-type="widget" data-appearance="default" class="bypass-html-filter">'
            . '{{widget type="X" title="Tom &amp; Jerry &quot;q&quot; &lt;b&gt;"}}</div>',
            $this->clean($stored)
        );
    }

    /**
     * Test other content is unchanged
     */
    public function testOtherContentIsUnchanged(): void
    {
        $content = '<div data-content-type="text">A &amp;amp; B</div><p>{{widget type="X" title="&amp;amp;"}}</p>';

        $this->assertSame($content, $this->clean($content));
        $this->assertNull($this->clean(null));
        $this->assertSame('', $this->clean(''));
    }

    /**
     * Test product and category attributes are prepared before the template filter
     */
    public function testProductAndCategoryAttributesArePreparedBeforeTheTemplateFilter(): void
    {
        $plugin = new PrepareWidgetElements();
        $stored = '<div data-content-type="widget">{{widget type="X" title="Tom &amp;amp; Jerry"}}</div>';
        $expected = '<div data-content-type="widget">{{widget type="X" title="Tom &amp; Jerry"}}</div>';

        $expectedArguments = [null, $expected, 'description'];
        $this->assertSame($expectedArguments, $plugin->beforeProductAttribute(null, null, $stored, 'description'));
        $this->assertSame($expectedArguments, $plugin->beforeCategoryAttribute(null, null, $stored, 'description'));
        $this->assertSame([null, 12.5, 'price'], $plugin->beforeProductAttribute(null, null, 12.5, 'price'));
    }
}
