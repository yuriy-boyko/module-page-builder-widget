/**
 * Adds the "Hide element frames" and "Reload widget previews" buttons and the "Preview as" store view selector of the CMS
 * Widget previews to the stage header (next to the viewport switcher). The selector is shown on CMS pages and blocks with CMS Widget elements, when there is more than one store view to
 * choose from.
 */
define([
    'MageOS_PageBuilderWidget/js/preview/context',
    'MageOS_PageBuilderWidget/js/preview/frames',
    'MageOS_PageBuilderWidget/js/preview/loader'
], function (previewContext, previewFrames, previewLoader) {
    'use strict';

    return function (PageBuilder) {
        Object.defineProperty(PageBuilder.prototype, 'viewportTemplate', {
            configurable: true,

            /**
             * @returns {String}
             */
            get: function () {
                return 'MageOS_PageBuilderWidget/preview/viewport-switcher';
            }
        });
        PageBuilder.prototype.widgetPreviewContext = previewContext;
        PageBuilder.prototype.widgetPreviewFrames = previewFrames;
        PageBuilder.prototype.widgetPreviewLoader = previewLoader;

        return PageBuilder;
    };
});
