<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit\Model\Config;

use DOMDocument;
use MageOS\PageBuilderWidget\Model\Config\Converter;
use PHPUnit\Framework\TestCase;

class ConverterTest extends TestCase
{
    private function convert(string $xml): array
    {
        $document = new DOMDocument();
        $document->loadXML($xml);

        return (new Converter())->convert($document);
    }

    public function testPreviewNodesAreRead(): void
    {
        $widgets = $this->convert(<<<'XML'
<widgets xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <widget id="w" class="Vendor\Module\Block\Widget">
        <previewTemplates>
            <previewTemplate name="Vendor_Module::a.phtml" xsi:type="string">Vendor_Module::preview/a.phtml</previewTemplate>
        </previewTemplates>
        <previewBlock>Vendor\Module\Block\Preview</previewBlock>
        <previewCss>Vendor_Module::css/preview.css</previewCss>
        <previewJs>Vendor_Module/js/preview</previewJs>
        <previewBlockArguments>
            <argument name="viewModel" xsi:type="object">Vendor\Module\ViewModel\Preview</argument>
        </previewBlockArguments>
    </widget>
</widgets>
XML);

        $widget = $widgets['w'];
        $this->assertSame(['Vendor_Module::a.phtml' => 'Vendor_Module::preview/a.phtml'], $widget['previewTemplates']);
        $this->assertSame('Vendor\Module\Block\Preview', $widget['previewBlock']);
        $this->assertSame('Vendor_Module::css/preview.css', $widget['previewCss']);
        $this->assertSame('Vendor_Module/js/preview', $widget['previewJs']);
        $this->assertSame(
            ['viewModel' => ['type' => 'object', 'value' => 'Vendor\Module\ViewModel\Preview']],
            $widget['previewBlockArguments']
        );
    }

    public function testCommentsInsidePreviewNodesAreIgnored(): void
    {
        $widgets = $this->convert(<<<'XML'
<widgets xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <widget id="w" class="Vendor\Module\Block\Widget">
        <previewTemplates>
            <!-- grid template -->
            <previewTemplate name="Vendor_Module::a.phtml" xsi:type="string">Vendor_Module::preview/a.phtml</previewTemplate>
        </previewTemplates>
        <previewBlockArguments>
            <!-- view model for the preview -->
            <argument name="viewModel" xsi:type="object">Vendor\Module\ViewModel\Preview</argument>
        </previewBlockArguments>
    </widget>
</widgets>
XML);

        $this->assertSame(['Vendor_Module::a.phtml' => 'Vendor_Module::preview/a.phtml'], $widgets['w']['previewTemplates']);
        $this->assertSame(['viewModel'], array_keys($widgets['w']['previewBlockArguments']));
    }
}
