<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Test\Unit\Controller\Adminhtml\ContentType;

use Magento\Framework\AuthorizationInterface;
use MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\WidgetElementAuthorization;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WidgetElementAuthorizationTest extends TestCase
{
    /**
     * Roles
     *
     * @return array<string, array{list<string>, bool}>
     */
    public static function roles(): array
    {
        return [
            'CMS Widget element' => [['MageOS_PageBuilderWidget::widget'], true],
            'Content > Widgets (roles from before 2.0)' => [['Magento_Widget::widget_instance'], true],
            'neither' => [['Magento_Cms::page'], false],
        ];
    }

    /**
     * Test the element or widgets permission is enough
     *
     * @param list<string> $allowed
     * @param bool $expected
     * @dataProvider roles
     */
    #[DataProvider('roles')]
    public function testTheElementOrWidgetsPermissionIsEnough(array $allowed, bool $expected): void
    {
        $authorization = $this->createStub(AuthorizationInterface::class);
        $authorization->method('isAllowed')->willReturnCallback(
            static fn (string $resource): bool => in_array($resource, $allowed, true)
        );
        $controller = new class ($authorization) {
            use WidgetElementAuthorization;

            /**
             * Constructor
             *
             * @param AuthorizationInterface $_authorization
             */
            public function __construct(protected AuthorizationInterface $_authorization)
            {
            }

            /**
             * Is allowed
             */
            public function isAllowed(): bool
            {
                return $this->_isAllowed();
            }
        };

        $this->assertSame($expected, $controller->isAllowed());
    }
}
