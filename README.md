# MageOS PageBuilder Widget Module for Magento

New page builder component named "CMS Widget".

---


## 🚀  Features

The **PageBuilder Widget** module allows the user to specify CMS widgets and relative configurations inside a dedicated page builder component named "CMS Widget".
As for all pagebuilder components this component is draggable and can be placed inside other components.

![plot](./doc/widget-sidebar_screenshot.png)

If supported, the page builder will show widget content inside stage preview.


## 🔌 How it works

### Parameter values

The CMS Widget element stores a standard `{{widget ...}}` directive, built by Magento (`Widget::getWidgetDeclaration()`),
so a widget gets its parameters as it does when it is placed in any other CMS content: text values are HTML-escaped once
(`Tom &amp; Jerry`). Print them with `$escaper->escapeHtml()` as usual; it doesn't encode an existing entity again, so
"Tom & Jerry" is shown as typed. `<script>` blocks are removed from text values when the element is saved.

The element stores the directive as the text of its `<div>`, which Page Builder HTML-encodes once more. The storefront
removes that layer before the CMS filter reads the directive. Earlier versions didn't, so their widgets got
`Tom &amp;amp; Jerry`; saved content is not rewritten, it renders correctly with this version.

#### Values Magento's directive parser would change

Magento url-decodes the parameters of a `{{widget}}` directive before it reads them, and url-encodes only values with
`{` or `}`, without escaping them. So a `%` sequence was decoded (`100%25` showed as `100%`, a link lost its `%20`), and
a `"` in a value with braces ended the value. With the Hyvä Widgets module installed, a value with a line break also
had its `"` changed to `'`, and a `}}` in it ended the directive.

The module url-encodes every text value with braces, `%` or a line break, after escaping it the way Magento escapes the
other values (`Plugin\EncodeWidgetDirectiveValues`, a plugin on `Widget::getWidgetDeclaration()`). The widget receives
such a value like any other: HTML-escaped once. This applies to the CMS Widget element and to widgets inserted with the
editor's "Insert Widget" button, in every editor. Content saved before is not changed until the widget is saved again.

When a widget is opened again with "Insert Widget", Magento's dialog read each value up to the next `"`: Page Builder
writes the quotes of a value as `\"` while the content is edited, so a value with a quote was cut there, and saving the
dialog stored it cut. The module reads the values itself (a mixin of `mage/adminhtml/wysiwyg/widget`) and decodes the
url-encoded ones, so the form shows them as entered.

### Widget Preview assignment

In order to create a widget preview you must create a new widget.xml file inside your module changing Magento_Widget xsd file inside "xsi:noNamespaceSchemaLocation" attribute of "widget" xml node.
Literally change
```
<widgets xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="urn:magento:module:Magento_Widget:etc/widget.xsd">
```
with that:
```
<widgets xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="urn:magento:module:MageOS_PageBuilderWidget:etc/widget.xsd">
```
Now you're able to specify new widget.xml nodes:
- previewTemplates
- previewCss
- previewJs
- previewBlock
- previewBlockArguments

#### previewTemplates XML node

This is where all starts :) inside this node you must specify each phtml preview file and his relation to the widget frontend phtml view.
So, checking widget.xml inside this module:
```
<widget id="catalog_product_link">
    <previewTemplates>
        <previewTemplate name="product/widget/link/link_block.phtml" xsi:type="string">MageOS_PageBuilderWidget::widget-preview/product/widget/link/link_block.phtml</previewTemplate>
        <previewTemplate name="product/widget/link/link_inline.phtml" xsi:type="string">MageOS_PageBuilderWidget::widget-preview/product/widget/link/link_inline.phtml</previewTemplate>
    </previewTemplates>
</widget>
```
As you know xml files are all merged so here we need to specify the widget id and then the previewTemplates node.
The Magento_Widget widget.xml specify widget's parameters and, inside of them, a "template" parameter where multiple templates are specified:
```
<parameter name="template" type="select" visible="true" translate="label">
    <label>Template</label>
    <option name="default" value="product/widget/link/link_block.phtml" selected="true" translate="label">
        <label>Product Link Block Template</label>
    </option>
    <option name="link_inline" value="product/widget/link/link_inline.phtml" translate="label">
        <label>Product Link Inline Template</label>
    </option>
</parameter>
```
For each of these options we need to copy the value inside "previewsTemplate" child "previewTemplate" node "name" attribute and our phtml preview file inside his content.
So, specifying the template inside widget configurations pagebuilder will keep the relative phtml preview.

#### previewCss XML node

For every preview this module allow to specify a dedicated CSS file.
Inside this file you can style your previews. 
Keep in mind that these files are included in each widget instance preview on pagebuilder.
Be sure to use enough specific css selectors avoiding conflicts with other components.
```
<widget id="products_list">
    <previewTemplates>
        <previewTemplate name="Magento_CatalogWidget::product/widget/content/grid.phtml" xsi:type="string">MageOS_PageBuilderWidget::widget-preview/product/widget/content/grid.phtml</previewTemplate>
    </previewTemplates>
    ...
    <previewCss>MageOS_PageBuilderWidget::css/widget/preview/products_list_and_grid.css</previewCss>
    ...
</widget>
```
ATTENTION: Remember to place this php snippet inside your phtml preview file for css inclusion:
```
<?= $block->getChildHtml("previewAssets"); ?>
```

#### previewJs XML node

For every preview this module allow to specify a dedicated Js file.
Inside this file you can add js actions and triggers to the preview.
Remember that mouse actions are not triggered on widgets preview elements so this JS is useful for animations only (ex: sliders scroll, ... )
```
<widget id="products_list">
    <previewTemplates>
        <previewTemplate name="Magento_CatalogWidget::product/widget/content/grid.phtml" xsi:type="string">MageOS_PageBuilderWidget::widget-preview/product/widget/content/grid.phtml</previewTemplate>
    </previewTemplates>
    ...
    <previewJs>MageOS_PageBuilderWidget/js/my-widget-preview-js-file</previewJs>
    ...
</widget>
```

ATTENTION: Remember to place this php snippet inside your phtml preview file for js inclusion (the same snippet as for previewCss):
```
<?= $block->getChildHtml("previewAssets"); ?>
```

#### previewBlock XML node

Sometimes you'll need to substitute the main Block class behind the preview choosing it instead of widget model inside "class" attribute.
You can specify this new PHP class in this node and it will be used replacing the original widget class:
```
<widget id="products_list">
    <previewTemplates>
        <previewTemplate name="Magento_CatalogWidget::product/widget/content/grid.phtml" xsi:type="string">MageOS_PageBuilderWidget::widget-preview/product/widget/content/grid.phtml</previewTemplate>
    </previewTemplates>
    <previewBlock>MageOS\PageBuilderWidget\Block\Adminhtml\Widget\Preview\ProductsList</previewBlock>
    ...
</widget>
```

#### previewBlockArguments XML node

As for previewBlock sometimes widget previews need to have specific methods for content retrieval and other stuff.
So, instead of specifying a new previewBlock node you can add a previewBlockArguments node.
Similar to view model pattern (but no need to implement ArgumentInterface there) you can specify an object that will be initialized for your preview:
```
 <widget id="products_list">
    <previewTemplates>
        <previewTemplate name="Magento_CatalogWidget::product/widget/content/grid.phtml" xsi:type="string">MageOS_PageBuilderWidget::widget-preview/product/widget/content/grid.phtml</previewTemplate>
    </previewTemplates>
    ...
    <previewBlockArguments>
        <argument name="viewModel" xsi:type="object">MageOS\PageBuilderWidget\ViewModel\Adminhtml\Widget\Preview\ProductImagePreview</argument>
    </previewBlockArguments>
</widget>
```
Then call his public methods inside your phtml preview:
```
<?php
...
/**  @var ProductImagePreview $productImagePreview */
$productImagePreview = $block->getData('viewModel');
...
<img src="<?= $productImagePreview->getProductImage($_item) ?>" width="75" height="75" />
...
```

## 🔧 Installation

1. Install it into your Mage-OS/Magento 2 project with composer:
    ```
    composer require mage-os/module-page-builder-widget
    ```

2. Enable module
    ```
    bin/magento module:enable MageOS_PageBuilderWidget
    bin/magento setup:upgrade
    ```

## 🤝 Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.


## 📄 License

The MIT License (MIT). Please see [License File](LICENSE) for more information.
