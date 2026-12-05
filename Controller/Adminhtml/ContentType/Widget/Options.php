<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\Widget;

use Magento\Widget\Controller\Adminhtml\Widget\LoadOptions;
use MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType\WidgetElementAuthorization;

/**
 * The options form of a widget for the CMS Widget element: Magento's admin/widget/loadOptions (same layout, see
 * pagebuilderwidget_contenttype_widget_options.xml), with the element's permission.
 */
class Options extends LoadOptions
{
    use WidgetElementAuthorization;

    public const ADMIN_RESOURCE = 'MageOS_PageBuilderWidget::widget';
}
