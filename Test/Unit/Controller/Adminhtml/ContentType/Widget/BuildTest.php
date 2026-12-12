<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit\Controller\Adminhtml\ContentType\Widget;

use MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\Widget\Build;
use Magento\Config\Model\Config\Source\Yesno;
use Magento\Framework\DataObject;
use Magento\Framework\Escaper;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;

/**
 * Magento's ObjectManager helper mocks the other constructor arguments of the controller.
 */
#[AllowMockObjectsWithoutExpectations]
class BuildTest extends TestCase
{
    /** @var Build */
    private Build $build;

    /**
     * Set up
     */
    protected function setUp(): void
    {
        $objectManager = $this->createStub(ObjectManagerInterface::class);
        $objectManager->method('get')->willReturnCallback(
            static fn (string $class) => $class === Yesno::class ? new Yesno() : null
        );
        $build = (new ObjectManager($this))->getObject(Build::class, [
            'objectManager' => $objectManager,
            'escaper' => new Escaper(),
        ]);
        $this->assertInstanceOf(Build::class, $build);
        $this->build = $build;
    }

    /**
     * Widget config
     */
    private function widgetConfig(): DataObject
    {
        return new DataObject(['parameters' => [
            'title' => new DataObject(['type' => 'text']),
            'mode' => new DataObject(['type' => 'select', 'values' => [
                ['value' => 'one', 'label' => 'One'],
                ['value' => 'two', 'label' => 'Two'],
            ]]),
            'enabled' => new DataObject(['type' => 'select', 'values' => [], 'source_model' => Yesno::class]),
            'tags' => new DataObject(['type' => 'multiselect']),
            'rows' => new DataObject(['type' => 'label']),
        ]]);
    }

    /**
     * Test unknown parameters are dropped instead of failing
     */
    public function testUnknownParametersAreDroppedInsteadOfFailing(): void
    {
        $params = $this->build->sanitizeWidgetParams(
            ['title' => 'Hello', 'not_declared' => 'x', 'pagebuilder_widget_directive' => '1'],
            $this->widgetConfig()
        );

        // pagebuilder_widget_directive was added by 1.x to every directive: not a parameter any more
        $this->assertSame(['title' => 'Hello'], $params);
    }

    /**
     * Test the preview options parameter is dropped even when the widget declares it
     */
    public function testThePreviewOptionsParameterIsDroppedEvenWhenTheWidgetDeclaresIt(): void
    {
        $config = $this->widgetConfig();
        $parameters = $config->getData('parameters');
        $parameters['pagebuilder_preview'] = new DataObject(['type' => 'label', 'visible' => '0']);
        $config->setData('parameters', $parameters);

        $params = $this->build->sanitizeWidgetParams(['title' => 'Hello', 'pagebuilder_preview' => 'x'], $config);

        $this->assertSame(['title' => 'Hello'], $params);
    }

    /**
     * Test selects keep an allowed value
     */
    public function testSelectsKeepAnAllowedValue(): void
    {
        $params = $this->build->sanitizeWidgetParams(['mode' => 'two', 'enabled' => '0'], $this->widgetConfig());

        $this->assertSame('two', $params['mode']);
        $this->assertSame('0', $params['enabled']);
    }

    /**
     * Test selects fall back to the first option for a value that is not allowed
     */
    public function testSelectsFallBackToTheFirstOptionForAValueThatIsNotAllowed(): void
    {
        $params = $this->build->sanitizeWidgetParams(['mode' => 'evil', 'enabled' => '7'], $this->widgetConfig());

        $this->assertSame('one', $params['mode']);
        $this->assertSame(1, $params['enabled']);
    }

    /**
     * Test text parameters lose script blocks
     */
    public function testTextParametersLoseScriptBlocks(): void
    {
        $params = $this->build->sanitizeWidgetParams(['title' => 'a<script>alert(1)</script>b'], $this->widgetConfig());

        $this->assertStringNotContainsString('<script', $params['title']);
        $this->assertStringNotContainsString('alert', $params['title']);
    }

    /**
     * A value with braces is url-encoded in the directive and url-decoded by the parser: its quotes must be entities.
     */
    public function testTextParametersAreEscapedOnceForTheDirective(): void
    {
        $params = $this->build->sanitizeWidgetParams(['title' => '{x} "q" & &amp;'], $this->widgetConfig());

        $this->assertSame('{x} &quot;q&quot; &amp; &amp;', $params['title']);
    }

    /**
     * Test every string of a list or of rows is sanitized
     */
    public function testEveryStringOfAListOrOfRowsIsSanitized(): void
    {
        $params = $this->build->sanitizeWidgetParams([
            'tags' => ['a&b', '<b>x</b>'],
            'rows' => ['1' => ['title' => 'T & C', 'list' => ['"q"'], 'object' => 5]],
        ], $this->widgetConfig());

        $this->assertSame(['a&amp;b', '&lt;b&gt;x&lt;/b&gt;'], $params['tags']);
        $this->assertSame(
            ['1' => ['title' => 'T &amp; C', 'list' => ['&quot;q&quot;'], 'object' => '']],
            $params['rows']
        );
    }
}
