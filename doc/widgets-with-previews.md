# Writing widgets for the CMS Widget element (with stage previews)

A guide for developers and AI coding assistants who write a Magento widget (`etc/widget.xml` + block + template) that
editors place with Page Builder's **CMS Widget** element of `mage-os/module-page-builder-widget`. It explains how the
stage preview of such a widget is made and what to do so that it looks right.

Short version: **a widget that renders well on the storefront before its scripts run needs nothing extra.** Preview
options are for widgets that render nothing, or something misleading, without their scripts.

## How a preview is made

1. The editor saves a CMS Widget element. Only the `{{widget ...}}` directive is stored, nothing else.
2. When the stage is shown, all directives of the stage go to the admin in one request, which sends them, signed, to
   the storefront of the store view being previewed (the "Preview widgets as" selector on CMS pages and blocks, the
   scope switcher on products and categories).
3. The storefront renders each directive with the normal widget filter, in a normal frontend request: frontend
   area, the store view's theme (or the page's, product's or category's custom theme), locale, currency and URLs.
   Your block and template run exactly as on the storefront, with the same parameters.
4. The admin shows each result in its own iframe, with the style sheets of that storefront page (the theme's CSS,
   fonts, body classes) but **without the page's scripts**: no RequireJS, no Alpine.js, no theme JavaScript.
5. The iframe is as wide as the page (the stage, or 767 px in Page Builder's mobile view) and clipped to the width of
   the element, so responsive classes and media queries react to the page width, as on the storefront. Its height
   follows the content. It ignores the mouse, so nothing in it is clickable.

What this means for a widget:

| Your widget... | In the stage preview |
| --- | --- |
| renders its HTML on the server (PHP template) | shown as on the storefront |
| uses theme CSS / Tailwind classes | styled as on the storefront, if those classes are in the theme's CSS (see Hyvä below) |
| hides parts with `x-cloak` until Alpine starts | those parts stay hidden (the preview hides `[x-cloak]`) |
| hides parts with `x-show` only, or with inline JS | those parts are **visible** (nothing hides them) |
| is a slider of Splide, Glide, Swiper or Slick | only the first slide is shown (default rules) |
| is any other slider started by a script | all slides are shown as the plain markup lays them out |
| builds its content in the browser (empty container + JS, Knockout `uiComponent`, AJAX) | empty: the element shows "This widget shows its content with JavaScript only, which does not run in the preview." |
| renders an empty string for this store view | the element shows "This widget shows no content for the previewed store view." |
| throws an exception | the element shows "Widget preview not available"; the exception is in the storefront's system log |

## Checklist

1. Write the widget as a normal storefront widget: `etc/widget.xml`, a block class implementing
   `Magento\Widget\Block\BlockInterface`, a template in `view/frontend/templates` (or `view/base`).
2. Escape output as usual. Text parameters arrive HTML-escaped once (see the README, "Parameter values"); print them
   with `$escaper->escapeHtml()`.
3. Render meaningful HTML on the server. Put the first state of anything interactive in the markup (the first slide,
   the first tab open, the closed state of a modal).
4. Hide what is hidden at first with `x-cloak` (Hyvä) or with CSS classes in the markup, not only with `x-show` or
   JavaScript, so it stays hidden before scripts run (on the storefront too).
5. Hyvä: make sure the Tailwind classes of your templates are compiled into the theme's CSS (see below).
6. Check the preview in the stage with the store views you support (Hyvä and Luma if you support both).
7. Only if the preview is still empty or misleading, add preview options (next section).

## Preview options

Declared in the widget's `etc/widget.xml`. They change only the stage preview, never the storefront.

```xml
<widgets xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="urn:magento:module:MageOS_PageBuilderWidget:etc/widget.xsd">
    <widget id="vendor_module_slider" class="Vendor\Module\Block\Widget\Slider">
        <label translate="true">Slider</label>
        <description translate="true">Image slider</description>
        <parameters>
            <!-- previewTemplates are looked up by the value of the "template" parameter -->
            <parameter name="template" xsi:type="select" required="true" visible="false">
                <label translate="true">Template</label>
                <options>
                    <option name="default" value="Vendor_Module::widget/slider.phtml" selected="true">
                        <label translate="true">Default Template</label>
                    </option>
                </options>
            </parameter>
            <!-- ... the widget's own parameters ... -->
        </parameters>
        <previewTemplates>
            <previewTemplate name="Vendor_Module::widget/slider.phtml" xsi:type="string">Vendor_Module::widget/slider-preview.phtml</previewTemplate>
        </previewTemplates>
        <previewCss>Vendor_Module::css/slider-preview.css</previewCss>
        <previewJs>Vendor_Module::js/slider-preview.js</previewJs>
    </widget>
</widgets>
```

| Option | Use it for | Notes |
| --- | --- | --- |
| `previewTemplates` | a simpler template for the stage, e.g. a static first slide | Keyed by the value of the widget's `template` parameter (the directive's value, or the parameter's default). A widget without a `template` parameter can't use it; use `previewBlock`. The preview template must exist in the frontend area (`view/frontend` or `view/base`); one that doesn't resolve is ignored and the widget's template is used. |
| `previewCss` | styles that only the stage needs | A static file of the storefront theme (`Vendor_Module::css/file.css`), added after the theme's styles in this widget's iframe only. |
| `previewJs` | a widget that really needs a script to show its first state | A static file (`Vendor_Module::js/file.js`, or the RequireJS name `Vendor_Module/js/file`), loaded as a plain `<script>` after the widget's HTML. **Turns scripts on for this widget's iframe** (and the inline scripts of its HTML). RequireJS, Alpine and the theme's scripts are still not loaded: the file must work on its own. It runs in a same-origin frame of the admin page, so it must be your module's own code, never anything taken from content. |
| `previewBlock` | a different block class for the stage | Gets the same parameters as the widget's block (plus `store_id`). Must implement `BlockInterface`. |
| `previewBlockArguments` | extra data for the block, e.g. a view model | Like layout arguments: `<argument name="viewModel" xsi:type="object">Vendor\Module\ViewModel\X</argument>` creates the class; other types are set as they are. |

Prefer, in this order: nothing → `previewTemplates` (or `previewCss`) → `previewBlock` → `previewJs`.

### Dependency

Preview options are elements of this module's widget schema. Magento's own schema rejects them, so a module whose
`widget.xml` declares preview options must require `mage-os/module-page-builder-widget` in its `composer.json` and list
`MageOS_PageBuilderWidget` in the `<sequence>` of its `etc/module.xml`. A widget without preview options needs neither.

## Hyvä: Tailwind classes

The preview uses the storefront theme's compiled CSS. Tailwind only compiles classes it finds in the files it scans,
so the classes of a module's templates are missing (on the storefront and in the preview) unless the module is
registered with the Hyvä theme build:

- an observer of `hyva_config_generate_before` (in `etc/frontend/events.xml`) that adds the module's path to the
  `extensions` list, and
- a `view/frontend/tailwind/tailwind.config.js` (or `tailwind-source.css`, depending on the Hyvä version) that names
  the module's templates as content,

then `bin/magento hyva:config:generate` and a rebuild of the theme's styles. See Hyvä's documentation on making
modules compatible with the Tailwind build. Symptom of missing classes: grid sliders whose slides stack vertically,
missing spacing or colours.

## Checking a preview

- Open a CMS page or block with the widget in Page Builder, edit it, save the element: the preview is rendered again.
- Switch "Preview widgets as" to each store view (and theme) you support. Mobile view (the phone icon) previews at the
  mobile width.
- The preview of one stage is a single request to `pagebuilderwidget/contenttype_widget/preview` in the browser's
  network tab; its response contains each widget's HTML, style sheets and scripts, and whether it failed.
- A failed preview is logged on the storefront side (`var/log/system.log`, "MageOS_PageBuilderWidget: unable to render
  the preview of ...").
- The storefront must be unaffected: preview templates, CSS and JS are never used there.

## Things to avoid

- Don't make the widget depend on admin-only data or on being rendered in the admin; it is always rendered by the
  storefront.
- Don't detect "preview mode" in the storefront template. Use `previewTemplates` or `previewBlock` instead.
- Don't rely on scripts for the first view of the widget (it hurts the storefront's first paint too).
- Don't put secrets or per-visitor data in the widget's HTML; previews are rendered without a visitor session.
