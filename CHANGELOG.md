# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## Unreleased
### Fixed
- Keep the widget when its preview cannot be rendered: a widget without a `previewTemplates` mapping could not be saved in the CMS Widget element (#23, #24 by @lucafuser)
- A select with a `source_model` was always saved with its first option (#25, #26 by @lucafuser)
- The widget form is serialized like a browser submit: with two fields of the same name the last one wins, unchecked checkboxes/radios and disabled fields are left out (#27, #28 by @lucafuser)
- A value containing `{` or `}` was shown url-encoded when the element was opened again (Magento url-encodes such values in the directive)
- Errors of the CMS Widget form (for example a widget that can't be built) are now shown in the form instead of the save silently doing nothing
- Previews of widgets without `previewJs` contained an empty `x-magento-init` script; the preview assets are always rendered through the secure HTML renderer
- XML comments inside `previewTemplates` or `previewBlockArguments` broke the widget configuration
- Text values reached the widget escaped twice, so a template printing them with `escapeHtml()` showed `Tom &amp; Jerry` for "Tom & Jerry": the element stores the directive as the text of its div, which Page Builder HTML-encodes once more, and the CMS filter passed that layer on. The storefront now removes it before the directive is read, so the widget gets its values escaped once, like a widget instance of Magento itself. Saved content is not changed; elements saved before this version render correctly as well.
- Re-opening a CMS Widget element loaded its options form twice (and the widget type list twice); edits made before the second load were lost
- The CMS Widget form was labelled "Text"; the `Metadata` controller declares `HttpPostActionInterface`
- With Hyvä Widgets installed no CMS Widget element could be saved (`TypeError: trim(): Argument #1 ($string) must be of type string, true given`): the `pagebuilder_widget_directive` parameter is now a string
- With Hyvä Widgets installed a text or WYSIWYG value with a line break and braces broke the widget: `{{media url="..."}}` lost the image and the text after it, `}}` removed the widget from the page. Such values are now url-encoded before the directive is built, as Magento itself stores them (the directive doesn't change without Hyvä Widgets). Elements that are already broken must be saved again.
- README: closing tag of the `previewJs` example, and the `previewAssets` note moved to the `previewJs` section

# 1.5.0 - 2026-05-14
### Added
- Declare PHP 8.5 compatibility in composer.json (now explicitly supports PHP 8.1 through 8.5)
### Fixed
- Fix previewTemplates xml node merge adding reference to xml config reader
- Guard `preg_replace_callback` in `WidgetContentSettingsCleanup` against null/empty content to avoid PHP 8.5 deprecation on null subjects
- Harden `Build::sanitizeWidgetParams` so `preg_replace`/`escapeHtml` never receive non-string values (centralized in `sanitizeStringValue`)
- Loosen `Build::isTypeValid` signature to accept mixed input from the request and validate type safely
- Add missing `getCacheKey(): string` / `getCacheKeyInfo(): array` return types on `Block\Adminhtml\Widget\Preview\NewWidget` to match parent contracts
- Consolidate `use` imports across `Block\Adminhtml\Widget\Preview\*` and related files

# 1.4.1
### Fixed
- Fix getCacheKey() return type from array to string matching parent contract

# 1.4.0
## Updated
- Update composer JSON making the module installable for Magento Opensource also

# 1.3.2
### Fixed
- Fix CSS issue hiding other modal form labels by @melindash (#10)

# 1.3.1
### Fixed
- Improve security and avoid script injection through admin widget preview builder controller

# 1.3.0
### Fixed
- Fix minor code syntax issues and dependencies declaration, add control on widget_type parameter passed for widget preview on adminhtml

# 1.2.0
### Fixed
- Fix not useful and broken validation on pagebuilder widget form ui component

## 1.1.1
### Updated
- Remove content_settings attribute on frontend for pages and blocks widgets placed into content

## 1.1.0
### Fixed
- Fix error for xml compilation on developer mode

## 1.0.0
### Added
- First Commit, now is possible to use CMS widgets with own previews inside pagebuilder with a dedicated component!
