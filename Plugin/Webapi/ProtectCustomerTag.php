<?php
/**
 * Copyright © Paazl. All rights reserved.
 * See COPYING.txt for license details.
 */
declare(strict_types=1);

namespace Paazl\CheckoutWidget\Plugin\Webapi;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Webapi\ServiceInputProcessor;
use Paazl\CheckoutWidget\Setup\Patch\Data\AddCustomerTagAttribute;

/**
 * Keeps customers from giving themselves a Paazl customer tag through REST or SOAP.
 *
 * Magento stores any custom attribute a customer sends for the own account, on registration too, whether
 * or not the attribute is on a customer form. Only the request input is corrected, not every save of a
 * customer, so code that assigns tags during a request of the customer keeps working.
 */
class ProtectCustomerTag
{
    /**
     * @var UserContextInterface
     */
    private $userContext;

    /**
     * @var CustomerRepositoryInterface
     */
    private $customerRepository;

    /**
     * @param UserContextInterface        $userContext
     * @param CustomerRepositoryInterface $customerRepository
     */
    public function __construct(
        UserContextInterface $userContext,
        CustomerRepositoryInterface $customerRepository
    ) {
        $this->userContext = $userContext;
        $this->customerRepository = $customerRepository;
    }

    /**
     * Put the stored tags back in a customer that was sent by a customer or a guest
     *
     * @param ServiceInputProcessor $subject
     * @param mixed[]               $result
     * @return mixed[]
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function afterProcess(ServiceInputProcessor $subject, array $result): array
    {
        foreach ($result as $param) {
            if ($param instanceof CustomerInterface
                && $param->getCustomAttribute(AddCustomerTagAttribute::ATTRIBUTE_CODE) !== null
                && !$this->isTrustedUser()
            ) {
                $param->setCustomAttribute(AddCustomerTagAttribute::ATTRIBUTE_CODE, $this->getStoredTags($param));
            }
        }

        return $result;
    }

    /**
     * Admin users and integrations may set tags; Magento checks their access to customers itself
     *
     * @return bool
     */
    private function isTrustedUser(): bool
    {
        return in_array(
            (int)$this->userContext->getUserType(),
            [UserContextInterface::USER_TYPE_ADMIN, UserContextInterface::USER_TYPE_INTEGRATION],
            true
        );
    }

    /**
     * Tags the logged-in customer has now; null for a new account
     *
     * @param CustomerInterface $customer
     * @return mixed
     */
    private function getStoredTags(CustomerInterface $customer)
    {
        $customerId = (int)$customer->getId();
        if (!$customerId
            || (int)$this->userContext->getUserType() !== UserContextInterface::USER_TYPE_CUSTOMER
            || $customerId !== (int)$this->userContext->getUserId()
        ) {
            return null;
        }

        try {
            $attribute = $this->customerRepository->getById($customerId)
                ->getCustomAttribute(AddCustomerTagAttribute::ATTRIBUTE_CODE);
        } catch (NoSuchEntityException $e) {
            return null;
        }

        return $attribute ? $attribute->getValue() : null;
    }
}
