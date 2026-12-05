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
    private Build $build;

    protected function setUp(): void
    {
        $objectManager = $this->createStub(ObjectManagerInterface::class);
        $objectManager->method('get')->willReturnCallback(
            static fn (string $class) => $class === Yesno::class ? new Yesno() : null
        );
        $this->build = (new ObjectManager($this))->getObject(Build::class, [
            'objectManager' => $objectManager,
            'escaper' => new Escaper(),
        ]);
    }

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

    public function testUnknownParametersAreDroppedInsteadOfFailing(): void
    {
        $params = $this->build->sanitizeWidgetParams(
            ['title' => 'Hello', 'not_declared' => 'x', 'pagebuilder_widget_directive' => '1'],
            $this->widgetConfig()
        );

        // pagebuilder_widget_directive was added by 1.x to every directive: not a parameter any more
        $this->assertSame(['title' => 'Hello'], $params);
    }

    public function testThePreviewOptionsParameterIsDroppedEvenWhenTheWidgetDeclaresIt(): void
    {
        $config = $this->widgetConfig();
        $parameters = $config->getData('parameters');
        $parameters['pagebuilder_preview'] = new DataObject(['type' => 'label', 'visible' => '0']);
        $config->setData('parameters', $parameters);

        $params = $this->build->sanitizeWidgetParams(['title' => 'Hello', 'pagebuilder_preview' => 'x'], $config);

        $this->assertSame(['title' => 'Hello'], $params);
    }

    public function testSelectsKeepAnAllowedValue(): void
    {
        $params = $this->build->sanitizeWidgetParams(['mode' => 'two', 'enabled' => '0'], $this->widgetConfig());

        $this->assertSame('two', $params['mode']);
        $this->assertSame('0', $params['enabled']);
    }

    public function testSelectsFallBackToTheFirstOptionForAValueThatIsNotAllowed(): void
    {
        $params = $this->build->sanitizeWidgetParams(['mode' => 'evil', 'enabled' => '7'], $this->widgetConfig());

        $this->assertSame('one', $params['mode']);
        $this->assertSame(1, $params['enabled']);
    }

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

    public function testEveryStringOfAListOrOfRowsIsSanitized(): void
    {
        $params = $this->build->sanitizeWidgetParams([
            'tags' => ['a&b', '<b>x</b>'],
            'rows' => ['1' => ['title' => 'T & C', 'list' => ['"q"'], 'object' => 5]],
        ], $this->widgetConfig());

        $this->assertSame(['a&amp;b', '&lt;b&gt;x&lt;/b&gt;'], $params['tags']);
        $this->assertSame(['1' => ['title' => 'T &amp; C', 'list' => ['&quot;q&quot;'], 'object' => '']], $params['rows']);
    }
}
