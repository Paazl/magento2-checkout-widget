<?php
/**
 * Copyright © 2019 Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Paazl\CheckoutWidget\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\Store;
use Paazl\CheckoutWidget\Model\Carrier\Paazlshipping;
use Paazl\CheckoutWidget\Model\System\Config\Source\ApiMode;
use Paazl\CheckoutWidget\Model\System\Config\Source\ApiVersion;

/**
 * Class Config
 *
 * @package Paazl\CheckoutWidget\Model
 */
class Config
{

    /**#@+
     * Constants
     */
    public const API_CONFIG_PATH = 'carriers/paazlshipping';
    public const MIN_NUMBER_OF_PROCESSING_DAYS = 1;
    public const MAX_NUMBER_OF_PROCESSING_DAYS = 99;
    /**#@-*/

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var Json
     */
    private $serializer;

    /**
     * Config constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param Json|null            $serializer
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        ?Json $serializer = null
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->serializer = $serializer ?: ObjectManager::getInstance()->get(Json::class);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getApiKey($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/api_key', $store);
    }

    /**
     * @param string                $key
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getValue($key, $store = null)
    {
        return $this->scopeConfig->getValue($key, ScopeInterface::SCOPE_STORE, $store);
    }

    /**
     * Get module version from config
     *
     * @return string
     */
    public function getVersion()
    {
        return $this->getValue(self::API_CONFIG_PATH . '/version');
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getApiSecret($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/api_secret', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getReferencePrefix($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/reference_prefix', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function isProductionApiMode($store = null)
    {
        return $this->getApiMode($store) == ApiMode::MODE_PRODUCTION;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getApiMode($store = null)
    {
        $mode = $this->getValue(self::API_CONFIG_PATH . '/api_modus', $store);
        if ($mode != ApiMode::MODE_PRODUCTION) {
            $mode = ApiMode::MODE_STAGING;
        }

        return (int)$mode;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return string
     */
    public function getApiVersion($store = null)
    {
        $mode = $this->getValue(self::API_CONFIG_PATH . '/api_version', $store);
        if ($mode != ApiVersion::VERSION_STABLE) {
            $mode = ApiVersion::VERSION_LATEST;
        }

        return $mode;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getSyncMethod($store = null): int
    {
        return (int)$this->getValue(self::API_CONFIG_PATH . '/sync_method', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getApiTimeout($store = null)
    {
        $result = (int)$this->getValue(self::API_CONFIG_PATH . '/api_timeout', $store);
        if ($result <= 0) {
            $result = 300;
        }

        return $result;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getDefaultCountry($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/default_country', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getDefaultPostcode($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/default_postcode', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return array
     */
    public function getAvailableTabs($store = null)
    {
        return explode(',', $this->getValue(self::API_CONFIG_PATH . '/widget_tabs', $store));
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function getNominatedDateEnabled($store = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::API_CONFIG_PATH . '/widget_nominated_date',
            ScopeInterface::SCOPE_STORE,
            $store
        );
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getWidgetSectionToggle($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/widget_section_mode', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getDefaultTab($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/widget_default_tab', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getShippingOptionsLimit($store = null)
    {
        return (int)$this->getValue(self::API_CONFIG_PATH . '/widget_shipping_options_limit', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getPickupLocationsPageLimit($store = null)
    {
        return (int)$this->getValue(self::API_CONFIG_PATH . '/widget_pickup_locations_page_limit', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getPickupLocationsLimit($store = null)
    {
        return (int)$this->getValue(self::API_CONFIG_PATH . '/widget_pickup_locations_limit', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int
     */
    public function getInitialPickupLocations($store = null)
    {
        return (int)$this->getValue(self::API_CONFIG_PATH . '/widget_initial_pickup_locations', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return string|null
     */
    public function getCustomCss($store = null)
    {
        if ($this->getWidgetTheme($store) == 'CUSTOM') {
            return $this->getValue(self::API_CONFIG_PATH . '/custom_css', $store);
        }
        return null;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return string
     */
    public function getWidgetTheme($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/widget_theme', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getDebugEnabled($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/debug', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function isHideOtherShippingMethods($store = null)
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/hide_method_select', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function showCarrierLogo($store = null)
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/show_carrier_logo', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function isCarrierActive($store = null)
    {
        return $this->isEnabled($store) &&
            in_array($this->getValue('carriers/' . Paazlshipping::CODE . '/active', $store), [1, 'true']);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return string
     */
    public function getFreeShippingMatrixLetter($store = null)
    {
        return (string)$this->getValue(self::API_CONFIG_PATH . '/freeshipping_matrix_letter', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function isFreeShippingEnabled($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/freeshipping_enabled', $store);
    }

    /**
     * @return mixed
     */
    public function isPriceIncludesTax($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/price_incl_tax', $store);
    }

    /**
     * @param null|Store|int|string $store
     * @return bool
     */
    public function isShippingPriceInDisplayCurrency($store = null)
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/shipping_price_in_display_currency', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function isEnabled($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/active', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function housenumberOnSecondStreet($store = null)
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/housenumber_second_street', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function housenumberExtensionOnThirdStreet($store = null)
    {
        if (!$this->housenumberOnSecondStreet($store)) {
            return false;
        }

        return (bool)$this->getValue(self::API_CONFIG_PATH . '/housenumber_extension_third_street', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed|null
     */
    public function getCustomDescription($store = null)
    {
        if (!$this->getValue(self::API_CONFIG_PATH . '/use_custom_description', $store)) {
            return null;
        }

        return $this->getValue(self::API_CONFIG_PATH . '/custom_description', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getDimensionsMetric($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/dimensions_metric', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeWidth($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/width_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeLength($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/length_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeHeight($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/height_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeVolume($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/volume_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function addVolume($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/add_volume', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return int|null
     */
    public function getProductAttributeNumberOfProcessingDays($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/number_of_processing_days_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeCountyOfManufacture($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/country_of_manufacture_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductStaticCountyOfManufacture($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/country_of_manufacture_static', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeHsTariffCode($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/hs_tariff_code_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductStaticHsTariffCode($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/hs_tariff_code_static', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getGoogleMapKey($store = null)
    {
        if ($this->getValue(self::API_CONFIG_PATH . '/googlemaps', $store)) {
            return $this->getValue(self::API_CONFIG_PATH . '/googlemaps_key', $store);
        }
        return null;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getTotalPrice($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/total_price', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getProductAttributeDeliveryMatrix($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/delivery_matrix_attribute', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function isCustomerTagMatrixEnabled($store = null)
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/customer_tag_enabled', $store);
    }

    /**
     * Customer attribute code holding the customer tags.
     *
     * @param null|Store|int|string $store
     *
     * @return string
     */
    public function getCustomerTagAttribute($store = null)
    {
        return trim((string)$this->getValue(self::API_CONFIG_PATH . '/customer_tag_attribute', $store));
    }

    /**
     * Customer tag -> delivery matrix position mapping, keyed by lower-cased tag.
     *
     * @param null|Store|int|string $store
     *
     * @return string[]
     */
    public function getCustomerTagMatrix($store = null)
    {
        $value = $this->getValue(self::API_CONFIG_PATH . '/customer_tag_matrix', $store);
        if (is_string($value) && $value !== '') {
            try {
                $value = $this->serializer->unserialize($value);
            } catch (\InvalidArgumentException $e) {
                $value = [];
            }
        }
        if (!is_array($value)) {
            return [];
        }

        $mapping = [];
        foreach ($value as $row) {
            $tag = mb_strtolower(trim((string)($row['tag'] ?? '')));
            $letter = strtoupper(trim((string)($row['matrix_letter'] ?? '')));
            if ($tag !== '' && $letter !== '') {
                $mapping[$tag] = $letter;
            }
        }

        return $mapping;
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return mixed
     */
    public function getCarrierTitle($store = null)
    {
        return $this->getValue(self::API_CONFIG_PATH . '/title', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function saveShippingInformationInstantly($store = null)
    {
        return !!$this->getValue(self::API_CONFIG_PATH . '/onestep_checkout_used', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function isUseLocalCopyOfWidgetJs($store = null)
    {
        return !!$this->getValue(self::API_CONFIG_PATH . '/use_local_js_for_widget', $store);
    }

    /**
     * @param null|Store|int|string $store
     *
     * @return bool
     */
    public function showWidgetOnFirstLoad($store = null)
    {
        return !!$this->getValue(self::API_CONFIG_PATH . '/show_on_firstload', $store);
    }

    /**
     * @param null|Store|int|string $store
     * @return float|null
     */
    public function getInsuranceValue($store = null): ?float
    {
        $value = $this->getValue(self::API_CONFIG_PATH . '/insurance_value', $store);
        if ($value === null || $value === '') {
            return null;
        }
        return abs((float)$value);
    }

    /**
     * @param null|Store|int|string $store
     * @return bool
     */
    public function getHouseNumberDefaultOption($store = null)
    {
        return !!$this->getValue(self::API_CONFIG_PATH . '/housenumber_default_value', $store);
    }

    /**
     * @param null|Store|int|string $store
     * @return bool
     */
    public function getAllowWithoutShippingOption($store = null)
    {
        return !!$this->getValue(self::API_CONFIG_PATH . '/allow_without_shipping_option', $store);
    }

    /**
     * Whether express checkouts, which skip the widget, get the first shipping option
     *
     * @param null|Store|int|string $store
     * @return bool
     */
    public function useDefaultOptionForExpress($store = null): bool
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/express_default_shipping_option', $store);
    }

    /**
     * @param null|Store|int|string $store
     * @return bool
     */
    public function saveCheckoutSelections($store = null)
    {
        return (bool)$this->getValue(self::API_CONFIG_PATH . '/save_checkout_selections', $store);
    }

    /**
     * Get list of customer fields to exclude from checkout selections API
     *
     * @param null|Store|int|string $store
     * @return array
     */
    public function getExcludedCustomerFields($store = null): array
    {
        $value = $this->getValue(self::API_CONFIG_PATH . '/exclude_customer_fields', $store);
        if (empty($value)) {
            return [];
        }
        return explode(',', $value);
    }

    /**
     * @param null|Store|int|string $store
     * @return int
     */
    public function getCheckoutSelectionsBatchSize($store = null): int
    {
        $value = (int)$this->getValue(self::API_CONFIG_PATH . '/checkout_selections_batch_size', $store);
        return $value > 0 ? $value : 100;
    }

    /**
     * Quiet-window in hours: rows are eligible to be sent once they have been
     * untouched for at least this many hours (or sooner if marked final).
     * Decimals are supported (e.g. 0.25 = 15 minutes).
     *
     * @param null|Store|int|string $store
     * @return float
     */
    public function getCheckoutSelectionsSettleHours($store = null): float
    {
        $value = (float)$this->getValue(self::API_CONFIG_PATH . '/checkout_selections_settle_hours', $store);
        return $value > 0 ? $value : 24.0;
    }

    /**
     * @param null|Store|int|string $store
     * @return bool
     */
    public function isCheckoutSelectionsCleanupEnabled($store = null): bool
    {
        return $this->scopeConfig->isSetFlag(
            self::API_CONFIG_PATH . '/checkout_selections_cleanup_enabled',
            ScopeInterface::SCOPE_STORE,
            $store
        );
    }

    /**
     * @param null|Store|int|string $store
     * @return int
     */
    public function getCheckoutSelectionsCleanupDays($store = null): int
    {
        $value = (int)$this->getValue(self::API_CONFIG_PATH . '/checkout_selections_cleanup_days', $store);
        return $value > 0 ? $value : 10;
    }

    /**
     * Check if deferred delivery is enabled
     *
     * @param null|Store|int|string $store
     * @return bool
     */
    public function isDeferredDeliveryEnabled($store = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::API_CONFIG_PATH . '/deferred_delivery_enabled',
            ScopeInterface::SCOPE_STORE,
            $store
        );
    }

    /**
     * Get number of days before scheduled delivery to transition order to processing
     *
     * @param null|Store|int|string $store
     * @return int
     */
    public function getDeferredDeliveryDaysBefore($store = null)
    {
        $value = (int)$this->getValue(self::API_CONFIG_PATH . '/deferred_delivery_days_before', $store);
        if ($value < 0) {
            $value = 1;
        }
        return $value;
    }
}
