<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Controller\Adminhtml\ContentType;

/**
 * Who may use the CMS Widget element: users with "Page Builder CMS Widget element" (MageOS_PageBuilderWidget::widget)
 * or with Content > Widgets (Magento_Widget::widget_instance, the only resource before 2.0, so existing roles keep
 * working).
 */
trait WidgetElementAuthorization
{
    /**
     * @inheritdoc
     *
     * @return bool
     */
    protected function _isAllowed()
    {
        return $this->_authorization->isAllowed('MageOS_PageBuilderWidget::widget')
            || $this->_authorization->isAllowed('Magento_Widget::widget_instance');
    }
}
