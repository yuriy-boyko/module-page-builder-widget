<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit\Plugin;

use MageOS\PageBuilderWidget\Plugin\WidgetContentSettingsCleanup;
use PHPUnit\Framework\TestCase;

class WidgetContentSettingsCleanupTest extends TestCase
{
    private function clean(?string $content): ?string
    {
        return (new WidgetContentSettingsCleanup())->afterGetContent(null, $content);
    }

    public function testPreviewIsRemovedAndTheDirectiveIsRestored(): void
    {
        $stored = '<div data-content-type="widget" data-appearance="default" content_settings="{&quot;preview&quot;:1}"'
            . ' class="bypass-html-filter">{{widget type="X" title="Tom &amp;amp; Jerry &amp;quot;q&amp;quot; &amp;lt;b&amp;gt;"}}</div>';

        $this->assertSame(
            '<div data-content-type="widget" data-appearance="default" class="bypass-html-filter">'
            . '{{widget type="X" title="Tom &amp; Jerry &quot;q&quot; &lt;b&gt;"}}</div>',
            $this->clean($stored)
        );
    }

    public function testOtherContentIsUnchanged(): void
    {
        $content = '<div data-content-type="text">A &amp;amp; B</div><p>{{widget type="X" title="&amp;amp;"}}</p>';

        $this->assertSame($content, $this->clean($content));
        $this->assertNull($this->clean(null));
        $this->assertSame('', $this->clean(''));
    }
}
