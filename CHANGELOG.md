# Changelog
All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](http://keepachangelog.com/en/1.0.0/)
and this project adheres to [Semantic Versioning](http://semver.org/spec/v2.0.0.html).

## Unreleased
### Changed
- Stage previews are rendered by the storefront of the previewed store view, with the widget's own storefront template
  and the theme's styles, and shown in iframes (Hyvä, Luma and other themes). All previews of a stage are loaded in one
  request; the admin signs it, and the storefront only renders signed requests. See the README, "Stage previews".
- A "Preview widgets as" store view selector in the stage toolbar of CMS pages and blocks; products and categories use
  the admin scope switcher. The custom theme of the page, product or category is used when set.
- The element stores only the widget directive: the `content_settings` attribute (a second copy of the values plus the
  rendered preview HTML) is no longer written. The form reads the widget and its values from the directive. Existing
  content keeps working; the attribute is dropped the next time the content is saved in Page Builder.
- `previewTemplates`, `previewCss`, `previewJs`, `previewBlock` and `previewBlockArguments` are applied by the
  storefront: preview templates must be storefront templates (`view/frontend` or `view/base`), and `previewJs` is a
  static script file. The preview templates, blocks and styles this module shipped for Magento's own widgets are
  removed: those widgets are previewed with their real templates.
### Added
- Setting "Storefront URL for Widget Previews" for servers that can't reach their own public URL, and a timeout setting
### Fixed
- The admin styles of the module were never compiled (`_extend.less` is only read in themes; now `_module.less`)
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
- Values that Magento's directive parser changes are url-encoded when a widget is saved, in the CMS Widget element and with the editor's "Insert Widget" button: `%` sequences were decoded (`100%25` showed as `100%`, a link lost its `%20`), a `"` in a value with braces cut the value and the following ones, and with Hyvä Widgets installed a value with a line break had its `"` changed to `'` and lost everything after a `}}` (`{{media url="..."}}` images in a WYSIWYG). See the README, "Values Magento's directive parser would change". Widgets already saved change only when they are saved again.
- "Insert Widget": a value with a double quote was cut at the quote when the widget was opened again in a Page Builder Text element (Page Builder writes the quote as `\"` while editing), and saving the dialog stored it cut. The dialog now reads the values with a mixin, and shows url-encoded values decoded.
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
