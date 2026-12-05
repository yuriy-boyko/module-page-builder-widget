/**
 * Reads the values of a widget correctly when it is opened again with "Insert Widget" in an editor.
 *
 * Magento's dialog reads each value up to the next double quote. Page Builder writes the quotes of a value as `\"`
 * while the content is edited, so a value with a quote was cut there, and saving the dialog stored the rest of it lost.
 * Values that are url-encoded in the directive (see Plugin\EncodeWidgetDirectiveValues) are decoded as the directive
 * parser does, so the form shows them as entered and they are not encoded again on save.
 */
define([], function () {
    'use strict';

    var VALUE = /([a-z0-9_]+)\s*=\s*"((?:\\.|[^"\\])*)"/gi;

    /**
     * @param {String} value
     * @returns {String}
     */
    function decodeValue(value) {
        // Page Builder's escaping of an encoded quote while the content is edited
        value = value.replace(/\\+"/g, '&quot;');

        if (value.indexOf('%') === -1) {
            return value;
        }

        try {
            return decodeURIComponent(value);
        } catch (e) {
            return value;
        }
    }

    /**
     * @param {String} widgetCode
     * @returns {Object} parameter values by name
     */
    function parseWidgetCode(widgetCode) {
        var values = {},
            match;

        VALUE.lastIndex = 0;

        while ((match = VALUE.exec(widgetCode)) !== null) {
            values[match[1]] = match[1] === 'type' ? match[2] : decodeValue(match[2]);
        }

        return values;
    }

    return function (target) {
        var Widget = window.WysiwygWidget && window.WysiwygWidget.Widget;

        if (!Widget) {
            return target;
        }

        /**
         * Same as Magento's initOptionValues() (lib/web/mage/adminhtml/wysiwyg/widget.js, copied from Magento 2.4.9),
         * with the values read by parseWidgetCode(). Compare with that method when Magento changes it.
         */
        Widget.prototype.initOptionValues = function () {
            var e, widgetCode, values;

            if (!this.wysiwygExists()) {
                return false;
            }

            e = this.getWysiwygNode();

            if (e.localName === 'span') {
                e = e.firstElementChild;
            }

            if (e != undefined && e.id) { //eslint-disable-line eqeqeq
                // attempt to Base64-decode id on selected node; exception is thrown if it is in fact not a widget node
                try {
                    widgetCode = window.Base64.idDecode(e.id);
                } catch (ex) {
                    return false;
                }

                if (widgetCode.indexOf('{{widget') !== -1) {
                    this.optionValues = new window.Hash({});
                    values = parseWidgetCode(widgetCode);
                    Object.keys(values).forEach(function (name) {
                        if (name === 'type') {
                            this.widgetEl.value = values[name];
                        } else {
                            this.optionValues.set(name, values[name]);
                        }
                    }, this);

                    this.loadOptions();
                }
            }
        };

        Widget.prototype.parseWidgetCode = parseWidgetCode;

        return target;
    };
});
