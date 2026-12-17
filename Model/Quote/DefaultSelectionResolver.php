<?php
/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Paazl\CheckoutWidget\Model\Quote;

use Magento\Quote\Api\Data\AddressInterface;
use Magento\Quote\Model\Quote;
use Paazl\CheckoutWidget\Helper\General;
use Paazl\CheckoutWidget\Model\Api\Converter\Checkout\ToShippingInfo;
use Paazl\CheckoutWidget\Model\Api\Converter\ShippingOptions;
use Paazl\CheckoutWidget\Model\Api\Field\DeliveryType;
use Paazl\CheckoutWidget\Model\Api\PaazlApiFactory;
use Paazl\CheckoutWidget\Model\Checkout\WidgetConfigProvider;
use Paazl\CheckoutWidget\Model\ExtInfoHandler;
use Throwable;

/**
 * Selects the first Paazl delivery option for quotes of customers who never saw the widget.
 *
 * Express payment buttons (e.g. on the cart page) skip the shipping step. The first option is also
 * the one the Paazlshipping carrier quotes as long as nothing is selected, so the customer gets the
 * option and the price shown in the payment sheet.
 */
class DefaultSelectionResolver
{
    /**
     * @var PaazlApiFactory
     */
    private $apiFactory;

    /**
     * @var WidgetConfigProvider
     */
    private $widgetConfigProvider;

    /**
     * @var ShippingOptions
     */
    private $shippingOptionsConverter;

    /**
     * @var ToShippingInfo
     */
    private $toShippingInfo;

    /**
     * @var ExtInfoHandler
     */
    private $extInfoHandler;

    /**
     * @var General
     */
    private $generalHelper;

    /**
     * DefaultSelectionResolver constructor.
     *
     * @param PaazlApiFactory      $apiFactory
     * @param WidgetConfigProvider $widgetConfigProvider
     * @param ShippingOptions      $shippingOptionsConverter
     * @param ToShippingInfo       $toShippingInfo
     * @param ExtInfoHandler       $extInfoHandler
     * @param General              $generalHelper
     */
    public function __construct(
        PaazlApiFactory $apiFactory,
        WidgetConfigProvider $widgetConfigProvider,
        ShippingOptions $shippingOptionsConverter,
        ToShippingInfo $toShippingInfo,
        ExtInfoHandler $extInfoHandler,
        General $generalHelper
    ) {
        $this->apiFactory = $apiFactory;
        $this->widgetConfigProvider = $widgetConfigProvider;
        $this->shippingOptionsConverter = $shippingOptionsConverter;
        $this->toShippingInfo = $toShippingInfo;
        $this->extInfoHandler = $extInfoHandler;
        $this->generalHelper = $generalHelper;
    }

    /**
     * Store the first available delivery option as the selection of the quote.
     *
     * The address is passed separately, because the quote still holds the previous one while
     * shipping information is being saved.
     *
     * @param Quote                 $quote
     * @param AddressInterface|null $address
     * @return bool Whether an option was available
     */
    public function apply(Quote $quote, ?AddressInterface $address = null): bool
    {
        try {
            $config = $this->widgetConfigProvider->setQuote($quote)->getConfig();
            if ($address && $address->getCountryId() && $address->getPostcode()) {
                $config['consigneeCountryCode'] = $address->getCountryId();
                $config['consigneePostalCode'] = $address->getPostcode();
            }

            $response = $this->shippingOptionsConverter->convert(
                $this->apiFactory->create($quote->getStoreId())->getShippingOptions($config)
            );
            $option = $response['shippingOptions'][0] ?? null;
            if (empty($option['identifier'])) {
                return false;
            }

            $info = $this->toShippingInfo->convert([
                'deliveryType' => DeliveryType::DELIVERY,
                'shippingOption' => $option
            ]);
            $this->extInfoHandler->setInfoToQuote($info, $quote);
        } catch (Throwable $e) {
            $this->generalHelper->addTolog('exception', sprintf(
                'Could not select a default shipping option for quote %s: %s',
                $quote->getId(),
                $e->getMessage()
            ));
            return false;
        }

        return true;
    }
}
