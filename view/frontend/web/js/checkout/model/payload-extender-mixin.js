/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */

/**
 * Tells the server that the customer could choose an option in the Paazl widget.
 *      Reason: express payment buttons save shipping information without showing the widget,
 *              only those may fall back to a default delivery option.
 */
define([
    'mage/utils/wrapper'
], function (wrapper) {
    'use strict';

    return function (payloadExtender) {
        return wrapper.wrap(payloadExtender, function (originalAction, payload) {
            var result = originalAction(payload) || payload,
                info = result.addressInformation;

            if (info && document.getElementById('widget_paazlshipping_paazlshipping')) {
                info['extension_attributes'] = info['extension_attributes'] || {};
                info['extension_attributes']['paazl_widget_shown'] = true;
            }

            return result;
        });
    };
});
