<?php
/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Paazl\CheckoutWidget\Test\Unit\Plugin\Webapi;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Api\AttributeInterface;
use Magento\Framework\Webapi\ServiceInputProcessor;
use Paazl\CheckoutWidget\Plugin\Webapi\ProtectCustomerTag;
use PHPUnit\Framework\TestCase;

/**
 * A tag in the REST or SOAP input of a customer or guest is replaced by the stored one.
 */
class ProtectCustomerTagTest extends TestCase
{
    /**
     * @return array<string, array{0: ?int, 1: int, 2: ?int, 3: ?string, 4: ?string}>
     */
    public static function untrustedProvider(): array
    {
        $customer = UserContextInterface::USER_TYPE_CUSTOMER;

        return [
            'customer with a tag keeps it' => [$customer, 7, 7, 'silver', 'silver'],
            'customer without a tag gets none' => [$customer, 7, 7, null, null],
            'customer registering another account' => [$customer, 7, null, 'silver', null],
            'customer sending another id' => [$customer, 7, 8, 'silver', null],
            'guest registering' => [UserContextInterface::USER_TYPE_GUEST, 0, null, null, null],
            'unknown user type' => [null, 0, null, null, null],
        ];
    }

    /**
     * @dataProvider untrustedProvider
     */
    public function testTagOfAnUntrustedUserIsReplaced(
        ?int $userType,
        int $userId,
        ?int $sentId,
        ?string $stored,
        ?string $expected
    ): void {
        $sent = $this->customer('vip', $sentId);
        $sent->expects($this->once())->method('setCustomAttribute')->with('paazl_customer_tag', $expected);

        $result = $this->plugin($userType, $userId, $stored)
            ->afterProcess($this->createMock(ServiceInputProcessor::class), [$sent, 'password']);

        $this->assertSame([$sent, 'password'], $result);
    }

    /**
     * @return array<string, array{0: int}>
     */
    public static function trustedProvider(): array
    {
        return [
            'admin' => [UserContextInterface::USER_TYPE_ADMIN],
            'integration' => [UserContextInterface::USER_TYPE_INTEGRATION],
        ];
    }

    /**
     * @dataProvider trustedProvider
     */
    public function testAdminsAndIntegrationsMaySetTheTag(int $userType): void
    {
        $sent = $this->customer('vip', 7);
        $sent->expects($this->never())->method('setCustomAttribute');

        $this->plugin($userType, 1, null)->afterProcess($this->createMock(ServiceInputProcessor::class), [$sent]);
    }

    public function testInputWithoutATagIsLeftAlone(): void
    {
        $sent = $this->customer(null, 7);
        $sent->expects($this->never())->method('setCustomAttribute');

        $this->plugin(UserContextInterface::USER_TYPE_CUSTOMER, 7, 'silver')
            ->afterProcess($this->createMock(ServiceInputProcessor::class), [$sent, 5, null]);
    }

    private function plugin(?int $userType, int $userId, ?string $stored): ProtectCustomerTag
    {
        $userContext = $this->createMock(UserContextInterface::class);
        $userContext->method('getUserType')->willReturn($userType);
        $userContext->method('getUserId')->willReturn($userId);
        $repository = $this->createMock(CustomerRepositoryInterface::class);
        $repository->method('getById')->with(7)->willReturn($this->customer($stored, 7));

        return new ProtectCustomerTag($userContext, $repository);
    }

    /**
     * @return CustomerInterface&\PHPUnit\Framework\MockObject\MockObject
     */
    private function customer(?string $tag, ?int $id): CustomerInterface
    {
        $attribute = null;
        if ($tag !== null) {
            $attribute = $this->createMock(AttributeInterface::class);
            $attribute->method('getValue')->willReturn($tag);
        }
        $customer = $this->createMock(CustomerInterface::class);
        $customer->method('getId')->willReturn($id);
        $customer->method('getCustomAttribute')->willReturn($attribute);

        return $customer;
    }
}
