<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit;

use DOMDocument;
use DOMElement;
use DOMNodeList;
use DOMXPath;
use MageOS\PageBuilderWidget\Plugin\Model\Config\RemoveLegacyPreviewNodes;
use PHPUnit\Framework\TestCase;

/**
 * Since 2.0 the module uses Magento's own widget schema and config converter: it must not replace them again.
 */
class DiConfigTest extends TestCase
{
    /** @var DOMXPath */
    private DOMXPath $xpath;

    /**
     * Set up
     */
    protected function setUp(): void
    {
        $document = new DOMDocument();
        $document->load(dirname(__DIR__, 2) . '/etc/di.xml');
        $this->xpath = new DOMXPath($document);
    }

    /**
     * Test Magento's widget schema and converter are not replaced
     */
    public function testMagentosWidgetSchemaAndConverterAreNotReplaced(): void
    {
        $this->assertSame(0, $this->query('//preference[@for="Magento\Widget\Model\Config\Converter"]')->length);
        $this->assertSame(0, $this->query('//type[@name="Magento\Widget\Model\Config\SchemaLocator"]')->length);
        $this->assertFileDoesNotExist(dirname(__DIR__, 2) . '/etc/widget.xsd');
        $this->assertFileDoesNotExist(dirname(__DIR__, 2) . '/etc/widget_file.xsd');
    }

    /**
     * Test preview options merge by item name
     */
    public function testPreviewOptionsMergeByItemName(): void
    {
        $ids = [];
        foreach ($this->query(
            '//type[@name="Magento\Widget\Model\Config\Reader"]/arguments/argument[@name="idAttributes"]/item'
        ) as $item) {
            $this->assertInstanceOf(DOMElement::class, $item);
            $ids[$item->getAttribute('name')] = trim($item->textContent);
        }

        $this->assertSame('name', $ids['/widgets/widget/parameters/parameter/block/data/item'] ?? null);
        $this->assertSame('name', $ids['/widgets/widget/parameters/parameter/block/data/item/item'] ?? null);
        // Magento's own ids stay (the argument replaces the reader's defaults)
        $this->assertSame('id', $ids['/widgets/widget'] ?? null);
        $this->assertSame('name', $ids['/widgets/widget/parameters/parameter'] ?? null);
        $this->assertSame('name', $ids['/widgets/widget/containers/container/template'] ?? null);
    }

    /**
     * Test the upgrade guard is registered
     */
    public function testTheUpgradeGuardIsRegistered(): void
    {
        $plugins = $this->query('//type[@name="Magento\Widget\Model\Config\FileResolver"]/plugin');

        $this->assertSame(1, $plugins->length);
        $plugin = $plugins->item(0);
        $this->assertInstanceOf(DOMElement::class, $plugin);
        $this->assertSame(RemoveLegacyPreviewNodes::class, $plugin->getAttribute('type'));
    }

    /**
     * The nodes of an XPath expression in etc/di.xml
     *
     * @param string $expression
     * @return DOMNodeList<\DOMNode|\DOMNameSpaceNode>
     */
    private function query(string $expression): DOMNodeList
    {
        $nodes = $this->xpath->query($expression);
        $this->assertNotFalse($nodes);

        return $nodes;
    }
}
