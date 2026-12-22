/**
 * Loads CMS Widget previews in batches: the previews asked for in the same moment (a stage opening with many widgets)
 * go to the server in one request. Results are kept until reload(), so a widget that Page Builder renders again (moved,
 * viewport switched) needs no new request. Errors are not kept: the next time the preview is asked for again.
 */
define([
    'jquery',
    'ko',
    'underscore',
    'mage/translate',
    'MageOS_PageBuilderWidget/js/preview/context'
], function ($, ko, _, $t, context) {
    'use strict';

    var MAX_BATCH = 50,
        cache = {},
        queues = {},
        counter = 0,
        reloads = ko.observable(0);

    /**
     * Removes a preview from the cache, unless it was asked for again since (reload)
     *
     * @param {Object} queue
     * @param {String} id
     */
    function forget(queue, id) {
        if (cache[queue.keys[id]] === queue.deferreds[id]) {
            delete cache[queue.keys[id]];
        }
    }

    /**
     * @param {Object} queue
     * @param {Array} ids
     */
    function send(queue, ids) {
        var items = {};

        _.each(ids, function (id) {
            items[id] = queue.items[id];
        });

        $.ajax({
            url: context.getConfig().url,
            method: 'POST',
            dataType: 'json',
            data: {
                'form_key': window.FORM_KEY,
                'store_id': queue.storeId,
                'theme_id': queue.themeId,
                'theme_from': queue.themeFrom,
                'theme_to': queue.themeTo,
                items: items
            }
        }).done(function (response) {
            _.each(ids, function (id) {
                var item = response && response.items ? response.items[id] : null;

                if (!response || response.error || !item) {
                    forget(queue, id);
                    queue.deferreds[id].reject(response && response.error ? response.error :
                        $t('The preview could not be loaded.'));

                    return;
                }
                if (item.error) {
                    forget(queue, id);
                }
                queue.deferreds[id].resolve({
                    head: response.head || '',
                    bodyClass: response.body_class || '',
                    baseUrl: response.base_url || '',
                    item: item
                });
            });
        }).fail(function (xhr) {
            _.each(ids, function (id) {
                forget(queue, id);
                queue.deferreds[id].reject(xhr && xhr.status === 403 ?
                    $t('You are not allowed to preview widgets.') : $t('The preview could not be loaded.'));
            });
        });
    }

    /**
     * @param {String} queueKey
     */
    function flush(queueKey) {
        var queue = queues[queueKey];

        delete queues[queueKey];
        _.each(_.chunk ? _.chunk(_.keys(queue.items), MAX_BATCH) : [_.keys(queue.items)], function (ids) {
            send(queue, ids);
        });
    }

    return {
        /**
         * Counts the calls of reload(): the previews subscribe to it
         */
        reloads: reloads,

        /**
         * Loads all previews again, for example after a block or product they show was changed in another tab
         */
        reload: function () {
            cache = {};
            reloads(reloads() + 1);
        },

        /**
         * @param {String} directive the widget directive of the element
         * @returns {Promise} resolved with {head, bodyClass, baseUrl, item: {html, css, js, error}}
         */
        load: function (directive) {
            var current = context.get(),
                queueKey = [current.storeId, current.themeId, current.themeFrom, current.themeTo].join('|'),
                key = queueKey + '|' + directive,
                deferred,
                queue,
                id;

            if (cache[key]) {
                return cache[key].promise();
            }
            deferred = cache[key] = $.Deferred();
            queue = queues[queueKey];
            if (!queue) {
                queue = queues[queueKey] = {
                    storeId: current.storeId,
                    themeId: current.themeId,
                    themeFrom: current.themeFrom,
                    themeTo: current.themeTo,
                    items: {},
                    keys: {},
                    deferreds: {}
                };
                setTimeout(flush.bind(null, queueKey), 30);
            }
            id = 'w' + (++counter);
            queue.items[id] = directive;
            queue.keys[id] = key;
            queue.deferreds[id] = deferred;

            return deferred.promise();
        }
    };
});
