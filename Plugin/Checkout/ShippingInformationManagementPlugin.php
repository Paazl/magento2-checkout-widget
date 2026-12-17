<?php
/**
 * Copyright © 2019 Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */

namespace Paazl\CheckoutWidget\Plugin\Checkout;

use Magento\Checkout\Api\Data\PaymentDetailsInterface;
use Magento\Checkout\Api\Data\ShippingInformationInterface;
use Magento\Checkout\Model\ShippingInformationManagement;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Api\ShipmentEstimationInterface;
use Magento\Quote\Model\Quote;
use Paazl\CheckoutWidget\Model\Api\Builder\Reference;
use Paazl\CheckoutWidget\Model\Api\PaazlApi;
use Paazl\CheckoutWidget\Model\Api\PaazlApiFactory;
use Paazl\CheckoutWidget\Model\Api\Processor\CheckoutInfoToQuote;
use Paazl\CheckoutWidget\Model\Carrier\Paazlshipping;
use Paazl\CheckoutWidget\Model\Api\ApiException;
use Paazl\CheckoutWidget\Model\Api\Field\DeliveryType;
use Paazl\CheckoutWidget\Model\Quote\Totals\AppendShippingMethods;
use Paazl\CheckoutWidget\Model\Config;
use Paazl\CheckoutWidget\Model\ExtInfoHandler;
use Paazl\CheckoutWidget\Model\Quote\DefaultSelectionResolver;
use Paazl\CheckoutWidget\Model\Quote\MissingSelectionResolver;

/**
 * Class ShippingInformationManagementPlugin
 *
 * @package Paazl\CheckoutWidget\Plugin\Checkout
 */
class ShippingInformationManagementPlugin
{
    /**
     * @var PaazlApiFactory
     */
    private $paazlApiFactory;

    /**
     * @var Reference
     */
    private $referenceBuilder;

    /**
     * @var CartRepositoryInterface
     */
    private $quoteRepository;

    /**
     * @var CheckoutInfoToQuote
     */
    private $checkoutInfoToQuote;

    /**
     * @var ShipmentEstimationInterface
     */
    private $shipmentEstimation;

    /**
     * @var ArrayManager
     */
    private $arrayManager;

    /**
     * @var AppendShippingMethods
     */
    private $appendShippingMethods;

    /**
     * @var Config
     */
    private $config;

    /**
     * @var ExtInfoHandler
     */
    private $extInfoHandler;

    /**
     * @var MissingSelectionResolver
     */
    private $missingSelectionResolver;

    /**
     * @var DefaultSelectionResolver
     */
    private $defaultSelectionResolver;

    /**
     * ShippingInformationManagementPlugin constructor.
     *
     * @param PaazlApiFactory                   $paazlApiFactory
     * @param Reference                         $referenceBuilder
     * @param CartRepositoryInterface           $quoteRepository
     * @param CheckoutInfoToQuote               $checkoutInfoToQuote
     * @param ShipmentEstimationInterface       $shipmentEstimation
     * @param ArrayManager                      $arrayManager
     * @param AppendShippingMethods             $appendShippingMethods
     * @param Config                            $config
     * @param ExtInfoHandler                    $extInfoHandler
     * @param MissingSelectionResolver          $missingSelectionResolver
     * @param DefaultSelectionResolver          $defaultSelectionResolver
     */
    public function __construct(
        PaazlApiFactory $paazlApiFactory,
        Reference $referenceBuilder,
        CartRepositoryInterface $quoteRepository,
        CheckoutInfoToQuote $checkoutInfoToQuote,
        ShipmentEstimationInterface $shipmentEstimation,
        ArrayManager $arrayManager,
        AppendShippingMethods $appendShippingMethods,
        Config $config,
        ExtInfoHandler $extInfoHandler,
        MissingSelectionResolver $missingSelectionResolver,
        DefaultSelectionResolver $defaultSelectionResolver
    ) {
        $this->paazlApiFactory = $paazlApiFactory;
        $this->referenceBuilder = $referenceBuilder;
        $this->quoteRepository = $quoteRepository;
        $this->checkoutInfoToQuote = $checkoutInfoToQuote;
        $this->shipmentEstimation = $shipmentEstimation;
        $this->arrayManager = $arrayManager;
        $this->appendShippingMethods = $appendShippingMethods;
        $this->config = $config;
        $this->extInfoHandler = $extInfoHandler;
        $this->missingSelectionResolver = $missingSelectionResolver;
        $this->defaultSelectionResolver = $defaultSelectionResolver;
    }

    /**
     * @param ShippingInformationManagement $subject
     * @param int                           $cartId
     * @param ShippingInformationInterface  $addressInformation
     *
     * @return null
     * @throws LocalizedException
     * @throws NoSuchEntityException
     * @throws ApiException
     */
    public function beforeSaveAddressInformation(
        ShippingInformationManagement $subject,
        $cartId,
        ShippingInformationInterface $addressInformation
    ) {
        $quote = $this->quoteRepository->getActive($cartId);

        if ($addressInformation->getShippingCarrierCode() === Paazlshipping::CODE) {
            // Getting the checkout information from Paazl
            /** @var PaazlApi $paazlApi */
            $paazlApi = $this->paazlApiFactory->create($quote->getStoreId());
            $result = $paazlApi->fetchCheckoutData($this->referenceBuilder->getQuoteReference($quote));

            // Checking pickupLocation
            if ($this->arrayManager->get('deliveryType', $result) === DeliveryType::PICKUP) {
                $pickupLocation = $this->arrayManager->get('pickupLocation', $result);
                $pickupLocationAddress = $this->arrayManager->get('address', $pickupLocation);

                // ... and set to address information
                $street = [];
                $street[] = $pickupLocationAddress['street'];
                $street[] = $pickupLocationAddress['streetNumber'] ?? '';
                $pickupLocationAddress = $this->arrayManager->remove('streetNumber', $pickupLocationAddress);
                $pickupLocationAddress['street'] = rtrim(implode(' ', $street));
                $addressInformation->getShippingAddress()
                    ->setCustomerAddressId(null)
                    ->setPostcode($this->arrayManager->get('postalCode', $pickupLocationAddress))
                    ->setStreet($this->arrayManager->get('street', $pickupLocationAddress))
                    ->setCity($this->arrayManager->get('city', $pickupLocationAddress))
                    ->setCountryId($this->arrayManager->get('country', $pickupLocationAddress))
                    ->setCompany($this->arrayManager->get('name', $pickupLocation))
                    ->setSaveInAddressBook(0);

                // ... also set to quote shipping address if exists
                if (($quoteShippingAddress = $quote->getShippingAddress())
                    && $quoteShippingAddress->getId()
                ) {
                    $quoteShippingAddress->setCustomerAddressId(null)
                        ->setPostcode($this->arrayManager->get('postalCode', $pickupLocationAddress))
                        ->setStreet($this->arrayManager->get('street', $pickupLocationAddress))
                        ->setCity($this->arrayManager->get('city', $pickupLocationAddress))
                        ->setCountryId($this->arrayManager->get('country', $pickupLocationAddress))
                        ->setCompany($this->arrayManager->get('name', $pickupLocation))
                        ->save();
                }
            }

            $this->checkoutInfoToQuote->process($quote);
            $this->assertDeliveryOptionSelected($quote, $addressInformation);

            // Force shipping rates to be recollected with new Paazl data
            $shippingAddress = $quote->getShippingAddress();
            $shippingAddress->setCollectShippingRates(true);
            $shippingAddress->collectShippingRates();
        }

        // Calling the observed method
        return null;
    }

    /**
     * Require a selected Paazl delivery option before leaving the shipping step.
     *
     * Without this check, the customer only runs into a failing order placement on the payment step.
     *
     * One-step checkouts save the address before an option is chosen, so they are skipped;
     * CartManagementPlugin still guards order placement there.
     *
     * Express checkouts never show the widget, so they can get the first option instead.
     *
     * @param Quote                        $quote
     * @param ShippingInformationInterface $addressInformation
     * @throws LocalizedException
     */
    private function assertDeliveryOptionSelected(
        Quote $quote,
        ShippingInformationInterface $addressInformation
    ): void {
        if ($this->config->saveShippingInformationInstantly($quote->getStoreId())) {
            return;
        }

        $info = $this->extInfoHandler->getInfoFromQuote($quote);
        if ($info && $info->getIdenfifier()) {
            return;
        }

        if ($this->config->useDefaultOptionForExpress($quote->getStoreId())
            && !$this->isWidgetShown($addressInformation)
            && $this->defaultSelectionResolver->apply($quote, $addressInformation->getShippingAddress())
        ) {
            return;
        }

        if ($this->missingSelectionResolver->isAllowedWithoutSelection($quote)) {
            return;
        }

        throw new LocalizedException(__('Please select a delivery option.'));
    }

    /**
     * Whether the customer could choose an option; set by payload-extender-mixin.js.
     *
     * @param ShippingInformationInterface $addressInformation
     * @return bool
     */
    private function isWidgetShown(ShippingInformationInterface $addressInformation): bool
    {
        $extensionAttributes = $addressInformation->getExtensionAttributes();

        return $extensionAttributes && $extensionAttributes->getPaazlWidgetShown();
    }

    /**
     * @param ShippingInformationManagement $subject
     * @param PaymentDetailsInterface       $paymentDetails
     * @param int                           $cartId
     * @return PaymentDetailsInterface
     * @throws NoSuchEntityException
     * @throws StateException
     */
    public function afterSaveAddressInformation(
        ShippingInformationManagement $subject,
        PaymentDetailsInterface $paymentDetails,
        $cartId
    ) {
        if ($this->config->isEnabled()) {
            $this->appendShippingMethods->append($paymentDetails->getTotals(), $cartId);
        }

        return $paymentDetails;
    }
}
