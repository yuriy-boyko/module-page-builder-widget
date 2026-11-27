define([
    'jquery',
    'underscore',
    'ko',
    'Magento_Ui/js/form/element/abstract',
    'Magento_PageBuilder/js/config',
    'mage/translate',
    'mage/utils/objects',
    'uiRegistry'
], function ($, _, ko, Abstract, Config, $t, objectUtils, registry) {
    'use strict';

    return Abstract.extend({
        chooserOptions: [{
            'type': '',
            'code': '',
            'name': $t('-- Please Select --'),
            'description': ''
        }],
        preview: null,
        errorMessage: null,
        formWidgetCode: null,
        optionsRequest: null,
        selectedWidgetCode: '',
        saveIsAvailable: false,
        selectedWidgetDescription: '',
        widgetHtmlForm: null,
        savedWidgetHtmlForm: null,
        widgetData: {},
        messages: {
            UNKOWN_ERROR: $t('Sorry, there was an error getting requested content. ' +
                'Please contact the store owner.'),
            UNKNOWN_SELECTION: $t('The currently selected widget does not exist.')
        },
        defaults: {
            elementTmpl: 'MageOS_PageBuilderWidget/form/element/widget-builder',
        },
        requestData: {
            method: 'POST',
            data: {
                'form_key': window.FORM_KEY
            }
        },

        /**
         * Init observable on widget content
         *
         * @returns {exports}
         */
        initObservable: function () {
            let self = this;
            this._super();
            this.observe('chooserOptions selectedWidgetCode saveIsAvailable '+
                'selectedWidgetDescription errorMessage widgetHtmlForm widgetData');
            this.selectedWidgetCode.subscribe(function(code) {
                self.initWidget(code);
            }, this);
            return this;
        },

        updateValue: function () {
            this.prepareForSave().fail(function () {});
        },

        prepareForSave: function () {
            let $form = $('#widgetForm' + this.uid);

            if (!this.saveIsAvailable() || !$form.length || this.widgetHtmlForm() === null) {
                return $.Deferred().resolve().promise();
            }

            return this.submitWidgetForm($form);
        },

        submitWidgetForm: function ($form) {
            let deferred = $.Deferred(),
                validationResult,
                self = this;

            if (!$form.length) {
                return deferred.resolve().promise();
            }

            $.data($form[0], 'validator', null);

            $form.validate({
                /**
                 * Ignores elements with .skip-submit, .no-display ancestor elements
                 */
                ignore: function () {
                    return jQuery(this).closest('.skip-submit, .no-display').length;
                },
                errorClass: 'mage-error'
            });

            validationResult = $form.valid();

            if (!validationResult) {
                return deferred.reject().promise();
            }

            let formElements = [],
                i = 0;
            Form.getElements($form[0]).each(function (e) {

                if (jQuery(e).closest('.skip-submit, .no-display').length === 0) {
                    formElements[i] = e;
                    i++;
                }
            });

            let params = this.serializeElements(formElements);
            let widgetData = this.getWidgetData();
            params["form_key"] = window.FORM_KEY;
            params["widget_type"] = widgetData.type;
            this.widgetData(params);

            let requestData = {
                method: 'POST',
                data: params
            };
            if (_.isEmpty(params["widget_type"])) {
                return deferred.resolve().promise();
            }
            $('body').trigger('processStart');
            $.ajax(objectUtils.nested(Config.getConfig(), this.saveFormUrlConfigPath), requestData)
                .always(function () {
                    $('body').trigger('processStop');
                }.bind(this))
                .done(function (response) {
                    let contentSettings,
                        regex,
                        match,
                        result;

                    if (
                        !response ||
                        _.isUndefined(response.widgetDeclaration) ||
                        response.widgetDeclaration === null ||
                        _.isUndefined(response.widgetData) ||
                        response.widgetData === null
                    ) {
                        self.errorMessage(this.messages.UNKOWN_ERROR);
                        deferred.reject();

                        return;
                    }

                    self.errorMessage(null);
                    regex = /(\w+)="([^"]*)"/g;
                    result = {widget_type: widgetData.type, values: {}};

                    while ((match = regex.exec(response.widgetData)) !== null) {
                        result.values[match[1]] = self.decodeDirectiveValue(match[2]);
                    }

                    contentSettings = registry.get(this.parentName + '.content_settings');
                    if (!contentSettings) {
                        self.errorMessage(this.messages.UNKOWN_ERROR);
                        deferred.reject();

                        return;
                    }

                    contentSettings.value(JSON.stringify({
                        "data": JSON.stringify(result),
                        "preview": response.widgetPreview,
                        "code": self.selectedWidgetCode()
                    }));

                    self.value(response.widgetDeclaration);
                    deferred.resolve(response);

                }.bind(this))
                .fail(function () {
                    self.errorMessage(this.messages.UNKOWN_ERROR);
                    deferred.reject();
                }.bind(this));

            return deferred.promise();
        },

        /**
         * A parameter value read back from the widget directive. Magento url-encodes values that contain reserved
         * characters ({ or }) and its directive parser url-decodes every parameter, so the form must do the same to show
         * the value as it was entered.
         *
         * @param {String} value
         * @returns {String}
         */
        decodeDirectiveValue: function (value) {
            if (value.indexOf('%') === -1) {
                return value;
            }
            try {
                return decodeURIComponent(value);
            } catch (e) {
                return value;
            }
        },

        getWidgetData: function () {
            let widgetCode = this.selectedWidgetCode();
            let widgetData = {
                'type': '',
                'code': $t('-- Please Select --'),
                'name': $t('-- Please Select --'),
                'description': ''
            };
            _.forEach(this.chooserOptions(), function(option) {
                if (option.code === widgetCode) {
                    widgetData = option;
                }
            });
            return widgetData;
        },

        serializeElements: function (elements) {
            let result = {};

            for (let i = 0; i < elements.length; i++) {
                let element = elements[i],
                    value;

                if (element.disabled || !element.name || element.type === 'file'
                    || element.type === 'submit' || element.type === 'button'
                ) {
                    continue;
                }
                if ((element.type === 'checkbox' || element.type === 'radio') && !element.checked) {
                    continue;
                }

                value = $(element).val();

                if (value === null || value === undefined) {
                    continue;
                }

                if (/\[\]$/.test(element.name)) {
                    let listKey = element.name.slice(0, -2);

                    result[listKey] = (result[listKey] || []).concat(value);
                } else {
                    result[element.name] = value;
                }
            }

            return result;
        },

        renderWidgetBuilder: function () {
            this.formWidgetCode = null;
            this.optionsRequest = null;
            if (_.isEmpty(this.value())) {
                this.renderWidgetSelect();
            } else {
                let decodedValue = JSON.parse(registry.get(this.parentName + '.content_settings').value());

                this.renderWidgetSelect(decodedValue.code);
                this.loadWidgetForm(decodedValue.code, decodedValue.data);
            }
        },

        /**
         * Loads the options form of a widget, once per selected widget: re-opening an element selects its widget type
         * again (through the type list and the select binding), which must not reload the form and drop the edits made
         * meanwhile.
         *
         * @param {String} widgetCode
         * @param {String} widgetJson {"widget_type": ..., "values": {...}}
         */
        loadWidgetForm: function (widgetCode, widgetJson) {
            let requestData;

            if (this.formWidgetCode === widgetCode) {
                return;
            }
            this.formWidgetCode = widgetCode;
            requestData = $.extend(true, {}, this.requestData);
            requestData.data.widget = widgetJson;

            $('body').trigger('processStart');
            $.ajax(objectUtils.nested(Config.getConfig(), this.formUrlConfigPath), requestData)
                .always(function () {
                    $('body').trigger('processStop');
                }.bind(this))
                .done(function (response) {
                    if (this.formWidgetCode === widgetCode) {
                        this.errorMessage(null);
                        this.widgetHtmlForm(response);
                    }
                }.bind(this))
                .fail(function () {
                    if (this.formWidgetCode === widgetCode) {
                        this.formWidgetCode = null;
                        this.errorMessage(this.messages.UNKOWN_ERROR);
                    }
                }.bind(this));
        },

        renderWidgetSelect: function (value = '') {
            let self = this,
                loading = this.optionsRequest !== null && this.optionsRequest.state() === 'pending';

            if (!loading) {
                // set before selectedWidgetCode, whose subscription calls this method again
                this.optionsRequest = $.Deferred();
            }
            if (_.isEmpty(value)) {
                this.saveIsAvailable(false);
            } else {
                this.saveIsAvailable(true);
                this.selectedWidgetCode(value);
            }
            if (loading) {
                return;
            }
            $('body').trigger('processStart');
            $.ajax(objectUtils.nested(Config.getConfig(), this.dataUrlConfigPath), this.requestData)
                .always(function () {
                    $('body').trigger('processStop');
                }.bind(this))
                .done(function (response) {
                    if (!_.isArray(response) || response.error) {
                        this.chooserOptions([{
                            'type': '',
                            'code': $t('-- Please Select --'),
                            'name': $t('-- Please Select --'),
                            'description': ''
                        }]);
                        this.errorMessage(this.messages.UNKOWN_ERROR);

                        return;
                    }
                    _.each(response, function(item, index) {
                        response[index].selected = false;
                        if (_.isEmpty(item.code)) {
                            response[index].code = $t('-- Please Select --');
                        }
                        if (value === item.code) {
                            if (value !== $t('-- Please Select --')) {
                                response[index].selected = true;
                                self.saveIsAvailable(true);
                                self.selectedWidgetCode(value);
                            }
                        }
                    });
                    this.chooserOptions(response);
                    // rendering the options resets the select to its first option: select the widget again (the
                    // options form of the same widget is not loaded again, see loadWidgetForm)
                    if (!_.isEmpty(value) && value !== $t('-- Please Select --') && this.selectedWidgetCode() !== value) {
                        this.selectedWidgetCode(value);
                    }
                }.bind(this))
                .fail(function () {
                    this.chooserOptions([{
                        'type': '',
                        'code': $t('-- Please Select --'),
                        'name': $t('-- Please Select --'),
                        'description': ''
                    }]);
                    this.errorMessage(this.messages.UNKOWN_ERROR);
                }.bind(this))
                .always(function () {
                    this.optionsRequest.resolve();
                }.bind(this));
        },

        initWidget: function (widgetCode) {
            let self = this,
                selectedWidget = null;

            if (
                widgetCode !== $t('-- Please Select --') && this.chooserOptions().length < 2
            ) {
                this.renderWidgetSelect(widgetCode);
            }

            if (!_.isEmpty(widgetCode) && widgetCode !== $t('-- Please Select --')) {
                this.saveIsAvailable(true);
            } else {
                this.saveIsAvailable(false);
            }
            _.forEach(this.chooserOptions(), function (option) {
                if (option.code === widgetCode) {
                    self.selectedWidgetDescription(option.description);
                    selectedWidget = JSON.stringify({
                        "widget_type": option.type,
                        "values": {}
                    });
                }
            });
            if (selectedWidget === null) {
                this.selectedWidgetDescription('');

                return;
            }
            if (this.value() !== '') {
                let currentValue = JSON.parse(registry.get(this.parentName + '.content_settings').value());

                if (currentValue["code"] === widgetCode) {
                    selectedWidget = currentValue["data"];
                }
            }
            this.loadWidgetForm(widgetCode, selectedWidget);
        }
    });
});
