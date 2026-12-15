/**
 * Adds the "Hide element frames" button and the "Preview as" store view selector of the CMS Widget previews to the stage
 * header (next to the viewport switcher). It is shown on CMS pages and blocks with CMS Widget elements, when there is more than one store view to
 * choose from.
 */
define([
    'MageOS_PageBuilderWidget/js/preview/context',
    'MageOS_PageBuilderWidget/js/preview/frames'
], function (previewContext, previewFrames) {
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

        return PageBuilder;
    };
});
