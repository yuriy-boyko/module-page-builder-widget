<?php
declare(strict_types=1);

namespace MageOS\PageBuilderWidget\Model\Config\ContentType\AdditionalData\Provider;

use Magento\Framework\UrlInterface;
use Magento\PageBuilder\Model\Config\ContentType\AdditionalData\ProviderInterface;

/**
 * The admin URL of a route, for the CMS Widget element's config (see the virtual types in etc/adminhtml/di.xml)
 */
class RouteUrl implements ProviderInterface
{
    public function __construct(
        private readonly UrlInterface $urlBuilder,
        private readonly string $route
    ) {
    }

    /**
     * @inheritdoc
     */
    public function getData(string $itemName): array
    {
        return [$itemName => $this->urlBuilder->getUrl($this->route)];
    }
}
