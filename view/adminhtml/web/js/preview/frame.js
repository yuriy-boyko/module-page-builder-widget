/**
 * Shows a CMS Widget preview in an iframe with the store's own head (theme styles) and body classes, so admin and
 * theme styles never meet and the theme's media queries work.
 *
 * The iframe is as wide as the page the widget would be on (the stage, or Page Builder's mobile width), the widget
 * inside it as wide as the element, and the rest is clipped: a widget in a narrow column gets the breakpoint of the
 * page, as on the storefront. The iframe ignores the mouse, so Page Builder's toolbar, editing and drag and drop work
 * over it. Scripts don't run unless the widget declares preview JS.
 */
define([
    'underscore',
    'Magento_PageBuilder/js/config'
], function (_, Config) {
    'use strict';

    /**
     * @param {String} value
     * @returns {String}
     */
    function escapeAttr(value) {
        return String(value).replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;');
    }

    /**
     * @param {Object} data {head, bodyClass, baseUrl, item: {html, css, js}}
     * @param {Number} width of the element
     * @returns {String}
     */
    function buildDocument(data, width) {
        var item = data.item,
            css = _.map(item.css || [], function (url) {
                return '<link rel="stylesheet" href="' + escapeAttr(url) + '">';
            }).join(''),
            js = _.map(item.js || [], function (url) {
                return '<script src="' + escapeAttr(url) + '"></script>';
            }).join('');

        return '<!DOCTYPE html><html><head><meta charset="utf-8">' +
            (data.baseUrl ? '<base href="' + escapeAttr(data.baseUrl) + '" target="_blank">' : '') +
            data.head + css +
            '<style>html,body{background:transparent}.mageos-pbw-preview-content{box-sizing:border-box;' +
            'display:flow-root}</style>' +
            '</head><body class="' + escapeAttr(data.bodyClass) + '">' +
            '<div class="mageos-pbw-preview-content" style="width:' + width + 'px">' + item.html + '</div>' +
            js + '</body></html>';
    }

    /**
     * @param {HTMLElement} host
     * @returns {HTMLElement} the element whose width the widget gets: the column, or the row, it is placed in
     */
    function getContainer(host) {
        var wrapper = host.closest('.pagebuilder-content-type-wrapper');

        return host.closest('.pagebuilder-column-inner') || (wrapper && wrapper.parentElement) || host.parentElement;
    }

    /**
     * @param {HTMLElement} element
     * @returns {Number} content width
     */
    function innerWidth(element) {
        var style = window.getComputedStyle(element);

        return Math.max(0, Math.floor(element.clientWidth - parseFloat(style.paddingLeft || 0) -
            parseFloat(style.paddingRight || 0)));
    }

    /**
     * The stage draws its own frame around the rows (the row is a bit narrower than the page). A widget that fills a
     * full-width or full-bleed row is as wide as the page on the storefront, so it is shown that wide: it reaches
     * over that frame. Otherwise the widget would wrap its text differently from the storefront.
     *
     * @param {HTMLElement} host
     * @param {HTMLElement} container
     * @returns {{width: Number, offset: Number}|null} width and (negative) left offset, null when not applicable
     */
    function getBleed(host, container) {
        var row = host.closest('[data-content-type="row"]'),
            canvas = host.closest('.pagebuilder-canvas'),
            appearance = row ? row.getAttribute('data-appearance') : '',
            rowBox,
            canvasBox,
            containerBox;

        if (!row || !canvas || (appearance !== 'full-bleed' && appearance !== 'full-width')) {
            return null;
        }
        rowBox = row.getBoundingClientRect();
        canvasBox = canvas.getBoundingClientRect();
        containerBox = container.getBoundingClientRect();
        // only when the widget fills the whole row (not in a column next to others)
        if (Math.abs(containerBox.width - rowBox.width) > 1 || Math.abs(containerBox.left - rowBox.left) > 1 ||
            canvasBox.width <= rowBox.width) {
            return null;
        }

        return {width: Math.floor(canvas.clientWidth), offset: Math.round(canvasBox.left - containerBox.left)};
    }

    /**
     * @param {HTMLElement} host
     * @param {Number} elementWidth
     * @returns {Number} width of the page the widget is on, for the active viewport
     */
    function getPageWidth(host, elementWidth) {
        var viewports = Config.getConfig('viewports') || {},
            viewport = viewports[Config.getConfig('viewport')] || {},
            conditions = viewport.conditions || {},
            maxWidth = parseInt(conditions['max-width'], 10),
            stage = host.closest('.pagebuilder-canvas') || host.closest('.pagebuilder-stage'),
            customWidth = parseInt(Config.getConfig('viewportWidth'), 10);

        // a width chosen in another module's width picker (preview only) wins over the viewport's own width
        if (customWidth) {
            return Math.max(customWidth, elementWidth);
        }

        if (maxWidth) {
            return Math.max(maxWidth, elementWidth);
        }

        return Math.max(stage ? stage.clientWidth : 0, elementWidth);
    }

    /**
     * @param {HTMLElement} host element the preview is shown in
     * @param {Object} data preview of the widget (see loader)
     * @param {String} emptyText shown when the widget has no height (content that only its scripts would show)
     * @returns {{layout: Function, destroy: Function}}
     */
    function mount(host, data, emptyText) {
        var container = getContainer(host),
            wrapper = document.createElement('div'),
            empty = document.createElement('div'),
            iframe = document.createElement('iframe'),
            elementWidth = innerWidth(container),
            bleed = getBleed(host, container),
            height = 0,
            contentObserver = null,
            containerObserver,
            destroyed = false;

        /**
         * Height of the element = height of the widget
         */
        function fitHeight() {
            var doc = iframe.contentDocument,
                content = doc ? doc.querySelector('.mageos-pbw-preview-content') : null,
                newHeight = content ? Math.ceil(content.getBoundingClientRect().height) : 0;

            // set only when it changes: setting it always would make the observers loop
            if (newHeight !== height) {
                height = newHeight;
                iframe.style.height = height + 'px';
                wrapper.style.height = height + 'px';
                empty.style.display = height ? 'none' : '';
            }
        }

        /**
         * Widths after a change of the column, the stage or the viewport
         */
        function layout() {
            var doc = iframe.contentDocument,
                content = doc ? doc.querySelector('.mageos-pbw-preview-content') : null;

            if (destroyed || !host.isConnected) {
                return;
            }
            bleed = getBleed(host, container);
            elementWidth = bleed ? bleed.width : innerWidth(container);
            wrapper.style.width = elementWidth + 'px';
            wrapper.style.marginLeft = bleed ? bleed.offset + 'px' : '';
            wrapper.style.maxWidth = bleed ? 'none' : '100%';
            iframe.style.width = getPageWidth(host, elementWidth) + 'px';
            if (content) {
                content.style.width = elementWidth + 'px';
            }
            fitHeight();
        }

        wrapper.className = 'mageos-pbw-preview-frame';
        // inline: the clipping must not depend on the admin theme's compiled styles
        wrapper.style.cssText = 'position:relative;overflow:hidden;max-width:100%;';
        iframe.style.cssText = 'position:absolute;top:0;left:0;border:0;display:block;pointer-events:none;';
        iframe.setAttribute('sandbox', data.item.js && data.item.js.length ?
            'allow-same-origin allow-scripts' : 'allow-same-origin');
        iframe.setAttribute('tabindex', '-1');
        iframe.setAttribute('aria-hidden', 'true');
        iframe.setAttribute('title', '');
        iframe.addEventListener('load', function () {
            var doc = iframe.contentDocument,
                content = doc ? doc.querySelector('.mageos-pbw-preview-content') : null;

            if (!content || destroyed) {
                return;
            }
            height = -1;
            fitHeight();
            if (window.ResizeObserver) {
                contentObserver = new window.ResizeObserver(fitHeight);
                contentObserver.observe(content);
            }
        });
        wrapper.appendChild(iframe);
        empty.className = 'pagebuilder-block-placeholder mageos-pbw-preview-empty';
        empty.style.display = 'none';
        empty.textContent = emptyText || '';
        host.innerHTML = '';
        host.appendChild(wrapper);
        host.appendChild(empty);
        if (bleed) {
            elementWidth = bleed.width;
            wrapper.style.marginLeft = bleed.offset + 'px';
            wrapper.style.maxWidth = 'none';
        }
        wrapper.style.width = elementWidth + 'px';
        iframe.style.width = getPageWidth(host, elementWidth) + 'px';
        iframe.srcdoc = buildDocument(data, elementWidth);

        containerObserver = window.ResizeObserver ? new window.ResizeObserver(layout) : null;
        if (containerObserver) {
            containerObserver.observe(container);
        }

        return {
            layout: layout,

            /**
             * Stops observing (the element was rendered again or removed)
             */
            destroy: function () {
                destroyed = true;
                if (contentObserver) {
                    contentObserver.disconnect();
                }
                if (containerObserver) {
                    containerObserver.disconnect();
                }
            }
        };
    }

    return {
        mount: mount,
        buildDocument: buildDocument
    };
});
