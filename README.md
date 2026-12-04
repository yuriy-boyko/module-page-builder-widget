# MageOS PageBuilder Widget Module for Magento

New page builder component named "CMS Widget".

---


## 🚀  Features

The **PageBuilder Widget** module allows the user to specify CMS widgets and relative configurations inside a dedicated page builder component named "CMS Widget".
As for all pagebuilder components this component is draggable and can be placed inside other components.

![plot](./doc/widget-sidebar_screenshot.png)

The stage shows each widget as the storefront renders it, with the theme of the store view being previewed (Hyvä,
Luma and others).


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

### Stage previews

The stage shows each CMS Widget element as the storefront renders it: the widget's own template, the theme's styles,
the store view's language, currency and URLs. Hyvä and Luma (and other themes) are supported the same way.

- **Rendered by the storefront.** All previews of a stage are sent in one request to the admin controller
  `pagebuilderwidget/contenttype_widget/preview`, which forwards them to the storefront of the store view being
  previewed (`pagebuilderwidget/preview/render`, a POST to the store view's secure base URL). The storefront renders
  them as a normal storefront request (frontend configuration, URLs and caches) inside a page of the store's theme,
  and returns the widgets with the page's style sheets and body classes. The storefront controller only accepts
  requests signed by the admin of the same installation (HMAC with a key derived from the deployment's encryption
  key, valid for 60 seconds and once), and only `{{widget}}` directives.
- **Shown in iframes.** Each preview is an iframe with the store's style sheets, so the theme's CSS and the admin's
  never meet. The iframe is as wide as the page (the stage, or Page Builder's mobile width), the widget inside it as
  wide as its element, the rest is clipped: a widget in a narrow column gets the breakpoints of the page, as on the
  storefront. The iframe ignores the mouse, so the element's toolbar, editing and drag and drop work as usual.
- **No scripts.** Preview iframes don't run scripts, so they show what a visitor sees before the page's scripts run.
  A few default rules (`MageOS_PageBuilderWidget::css/preview.css`) show only the first slide of common sliders and
  hide Alpine's `x-cloak` parts. A widget that shows nothing without its scripts gets a note instead of an empty box.
- **Store view.** CMS pages and blocks get a "Preview widgets as" selector in the stage toolbar (when they have CMS
  Widget elements and more than one store view to choose from): the store views the page or block is assigned to,
  by default the default store view. It only changes how previews look, never which store view is edited or what is
  saved. Products and categories use the store view of the admin scope switcher. The theme is the custom theme of
  the page, product or category when it has one, otherwise the store view's theme.

#### When the server can't reach its own storefront URL

Behind some load balancers, firewalls or TLS terminations a server can't call its own public URL. Set **Stores >
Configuration > Content Management > Page Builder CMS Widget > Storefront URL for Widget Previews** to an address the
server reaches the storefront at (for example `http://127.0.0.1` or the web server's internal host name): the request
then goes there with the public host name in the `Host` header and the scheme in `X-Forwarded-Proto`. When the
storefront can't be reached, each element shows the reason instead of a preview (details in the system log).

#### Preview options of a widget (widget.xml)

A widget is previewed with its own storefront template by default. A widget that is too complex for that (or needs
its scripts to show something) can declare preview options in a widget.xml that uses this module's schema:
```xml
<widgets xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="urn:magento:module:MageOS_PageBuilderWidget:etc/widget.xsd">
    <widget id="my_slider">
        <previewTemplates>
            <!-- name: the widget's template (the value of its "template" parameter) -->
            <previewTemplate name="widget/slider.phtml" xsi:type="string">Vendor_Module::widget/slider-preview.phtml</previewTemplate>
        </previewTemplates>
        <previewCss>Vendor_Module::css/slider-preview.css</previewCss>
        <previewJs>Vendor_Module::js/slider-preview.js</previewJs>
        <previewBlock>Vendor\Module\Block\Widget\SliderPreview</previewBlock>
        <previewBlockArguments>
            <argument name="viewModel" xsi:type="object">Vendor\Module\ViewModel\SliderPreview</argument>
        </previewBlockArguments>
    </widget>
</widgets>
```
- `previewTemplates`: the template used in the stage instead of the widget's template, per widget template. Preview
  templates are storefront templates (`view/frontend` or `view/base`); one that doesn't exist there is ignored.
- `previewCss`: a style sheet added to the widget's preview (a static file of the storefront theme).
- `previewJs`: a script (static file, plain JavaScript) added to the widget's preview; the preview iframe of a widget
  with `previewJs` runs scripts. A RequireJS module name (`Vendor_Module/js/file`) is read as `Vendor_Module::js/file.js`.
- `previewBlock`: the block class used in the stage instead of the widget's class.
- `previewBlockArguments`: data added to the block, like layout arguments (`xsi:type="object"` creates the class).

All options are optional. The block, template and assets are only used in the stage, never on the storefront.
A module whose widget.xml declares preview options must depend on this module (`composer.json` and the `<sequence>`
of `etc/module.xml`): Magento's own widget schema doesn't accept these elements.

**Writing a widget for the CMS Widget element** (for developers and AI coding assistants): see
[doc/widgets-with-previews.md](doc/widgets-with-previews.md) — how previews are made, what shows in them and what
doesn't (scripts, `x-show`, sliders, Hyvä Tailwind classes), a checklist, the preview options in detail and how to
check a preview.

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
