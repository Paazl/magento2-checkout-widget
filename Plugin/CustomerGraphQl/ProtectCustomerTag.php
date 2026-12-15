<?php
/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Paazl\CheckoutWidget\Plugin\CustomerGraphQl;

use Paazl\CheckoutWidget\Setup\Patch\Data\AddCustomerTagAttribute;

/**
 * Keeps customers from giving themselves a Paazl customer tag through GraphQL.
 *
 * The create and update customer mutations are only used by guests and customers, and Magento stores any
 * custom attribute they send. The tag is taken out of the input, which leaves a stored tag unchanged.
 */
class ProtectCustomerTag
{
    /**
     * Serves both CreateCustomerAccount and UpdateCustomerAccount, which take the input at another position
     *
     * @param object $subject
     * @param mixed  ...$arguments
     * @return mixed[]
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function beforeExecute($subject, ...$arguments): array
    {
        foreach ($arguments as $position => $argument) {
            if (is_array($argument) && is_array($argument['custom_attributes'] ?? null)) {
                $arguments[$position]['custom_attributes'] = array_values(array_filter(
                    $argument['custom_attributes'],
                    static fn ($attribute): bool =>
                        ($attribute['attribute_code'] ?? null) !== AddCustomerTagAttribute::ATTRIBUTE_CODE
                ));
            }
        }

        return $arguments;
    }
}
