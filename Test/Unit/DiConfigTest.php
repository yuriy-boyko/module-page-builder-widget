<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit;

use DOMDocument;
use DOMXPath;
use MageOS\PageBuilderWidget\Plugin\Model\Config\RemoveLegacyPreviewNodes;
use PHPUnit\Framework\TestCase;

/**
 * Since 2.0 the module uses Magento's own widget schema and config converter: it must not replace them again.
 */
class DiConfigTest extends TestCase
{
    private DOMXPath $xpath;

    protected function setUp(): void
    {
        $document = new DOMDocument();
        $document->load(dirname(__DIR__, 2) . '/etc/di.xml');
        $this->xpath = new DOMXPath($document);
    }

    public function testMagentosWidgetSchemaAndConverterAreNotReplaced(): void
    {
        $this->assertSame(0, $this->xpath->query('//preference[@for="Magento\Widget\Model\Config\Converter"]')->length);
        $this->assertSame(0, $this->xpath->query('//type[@name="Magento\Widget\Model\Config\SchemaLocator"]')->length);
        $this->assertFileDoesNotExist(dirname(__DIR__, 2) . '/etc/widget.xsd');
        $this->assertFileDoesNotExist(dirname(__DIR__, 2) . '/etc/widget_file.xsd');
    }

    public function testPreviewOptionsMergeByItemName(): void
    {
        $ids = [];
        foreach ($this->xpath->query(
            '//type[@name="Magento\Widget\Model\Config\Reader"]/arguments/argument[@name="idAttributes"]/item'
        ) as $item) {
            $ids[$item->getAttribute('name')] = trim($item->textContent);
        }

        $this->assertSame('name', $ids['/widgets/widget/parameters/parameter/block/data/item'] ?? null);
        $this->assertSame('name', $ids['/widgets/widget/parameters/parameter/block/data/item/item'] ?? null);
        // Magento's own ids stay (the argument replaces the reader's defaults)
        $this->assertSame('id', $ids['/widgets/widget'] ?? null);
        $this->assertSame('name', $ids['/widgets/widget/parameters/parameter'] ?? null);
        $this->assertSame('name', $ids['/widgets/widget/containers/container/template'] ?? null);
    }

    public function testTheUpgradeGuardIsRegistered(): void
    {
        $plugins = $this->xpath->query('//type[@name="Magento\Widget\Model\Config\FileResolver"]/plugin');

        $this->assertSame(1, $plugins->length);
        $this->assertSame(RemoveLegacyPreviewNodes::class, $plugins->item(0)->getAttribute('type'));
    }
}
