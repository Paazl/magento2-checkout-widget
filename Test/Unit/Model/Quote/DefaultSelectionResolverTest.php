<?php
/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Paazl\CheckoutWidget\Test\Unit\Model\Quote;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Stdlib\ArrayManager;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Paazl\CheckoutWidget\Helper\General;
use Paazl\CheckoutWidget\Model\Api\ApiException;
use Paazl\CheckoutWidget\Model\Api\Converter\Checkout\ToShippingInfo;
use Paazl\CheckoutWidget\Model\Api\Converter\ShippingOptions;
use Paazl\CheckoutWidget\Model\Api\Field\DeliveryType;
use Paazl\CheckoutWidget\Model\Api\PaazlApi;
use Paazl\CheckoutWidget\Model\Api\PaazlApiFactory;
use Paazl\CheckoutWidget\Model\Checkout\WidgetConfigProvider;
use Paazl\CheckoutWidget\Model\ExtInfoHandler;
use Paazl\CheckoutWidget\Model\Quote\DefaultSelectionResolver;
use Paazl\CheckoutWidget\Model\ShippingInfo;
use Paazl\CheckoutWidget\Model\ShippingInfoFactory;
use Paazl\CheckoutWidget\Test\Unit\UnitTestCase;

class DefaultSelectionResolverTest extends UnitTestCase
{
    /**
     * @var array
     */
    private $requestedConfig = [];

    /**
     * @var ShippingInfo|null
     */
    private $storedInfo;

    /**
     * @param string|\Throwable $response
     * @return bool
     */
    private function applyWithResponse($response): bool
    {
        $api = $this->createStub(PaazlApi::class);
        $api->method('getShippingOptions')->willReturnCallback(function (array $config) use ($response) {
            $this->requestedConfig = $config;
            if ($response instanceof \Throwable) {
                throw $response;
            }
            return $response;
        });
        $apiFactory = $this->createStub(PaazlApiFactory::class);
        $apiFactory->method('create')->willReturn($api);

        $configProvider = $this->createStub(WidgetConfigProvider::class);
        $configProvider->method('setQuote')->willReturnSelf();
        $configProvider->method('getConfig')->willReturn([
            'consigneeCountryCode' => 'NL',
            'consigneePostalCode' => '1000AA'
        ]);

        $infoFactory = $this->createStub(ShippingInfoFactory::class);
        $infoFactory->method('create')->willReturn(new ShippingInfo());

        $extInfoHandler = $this->createStub(ExtInfoHandler::class);
        $extInfoHandler->method('setInfoToQuote')->willReturnCallback(function (ShippingInfo $info) {
            $this->storedInfo = $info;
        });

        $address = $this->createStub(Address::class);
        $address->method('getCountryId')->willReturn('BE');
        $address->method('getPostcode')->willReturn('2000');

        $general = $this->createStub(General::class);
        $resolver = new DefaultSelectionResolver(
            $apiFactory,
            $configProvider,
            new ShippingOptions(new Json(), $general),
            new ToShippingInfo($infoFactory, new Json(), new ArrayManager()),
            $extInfoHandler,
            $general
        );

        return $resolver->apply($this->createStub(Quote::class), $address);
    }

    public function testStoresFirstOptionForTheSubmittedAddress()
    {
        $this->assertTrue($this->applyWithResponse(json_encode(['shippingOptions' => [
            [
                'identifier' => 'DPD',
                'name' => 'DPD Home',
                'rate' => 4.95,
                'deliveryDates' => [['deliveryDate' => '2026-12-21', 'pickupDate' => '2026-12-18']]
            ],
            ['identifier' => 'UPS', 'name' => 'UPS', 'rate' => 9.95]
        ]])));

        $this->assertSame('BE', $this->requestedConfig['consigneeCountryCode']);
        $this->assertSame('2000', $this->requestedConfig['consigneePostalCode']);
        $this->assertSame(DeliveryType::DELIVERY, $this->storedInfo->getType());
        $this->assertSame('DPD', $this->storedInfo->getIdenfifier());
        $this->assertSame('DPD Home', $this->storedInfo->getOptionTitle());
        $this->assertSame(4.95, $this->storedInfo->getPrice());
        $this->assertSame('2026-12-21', $this->storedInfo->getPreferredDeliveryDate());
        $this->assertSame('2026-12-18', $this->storedInfo->getCarrierPickupDate());
    }

    public function testStoresNothingWithoutOptions()
    {
        $this->assertFalse($this->applyWithResponse('{"shippingOptions":[]}'));
        $this->assertNull($this->storedInfo);
    }

    public function testStoresNothingWhenPaazlCannotBeReached()
    {
        $this->assertFalse($this->applyWithResponse(new ApiException('timeout')));
        $this->assertNull($this->storedInfo);
    }
}
