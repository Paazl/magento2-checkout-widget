<?php
/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Paazl\CheckoutWidget\Test\Unit\Plugin\CustomerGraphQl;

use Paazl\CheckoutWidget\Plugin\CustomerGraphQl\ProtectCustomerTag;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * The tag is taken out of the input of the customer mutations, everything else is passed on.
 */
class ProtectCustomerTagTest extends TestCase
{
    public function testTheTagIsRemovedFromACreateAndAnUpdate(): void
    {
        $tag = ['attribute_code' => 'paazl_customer_tag', 'value' => 'vip'];
        $other = ['attribute_code' => 'shoe_size', 'value' => '42'];
        $sent = ['firstname' => 'A', 'custom_attributes' => [$tag, $other]];
        $clean = ['firstname' => 'A', 'custom_attributes' => [$other]];
        $customer = new stdClass();
        $store = new stdClass();
        $plugin = new ProtectCustomerTag();

        $this->assertSame([$clean, $store], $plugin->beforeExecute(new stdClass(), $sent, $store));
        $this->assertSame([$customer, $clean, $store], $plugin->beforeExecute(new stdClass(), $customer, $sent, $store));
    }

    public function testInputWithoutCustomAttributesIsLeftAlone(): void
    {
        $data = ['firstname' => 'A'];

        $this->assertSame([$data], (new ProtectCustomerTag())->beforeExecute(new stdClass(), $data));
    }
}
