<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;

/**
 * Plugin on Magento\InventoryApi\Api\SourceItemsDeleteInterface: deleted source items.
 */
class SourceItemsDeletePlugin
{
    /** @var AvailabilityChangeTracker */
    private $availabilityChangeTracker;

    /**
     * @param AvailabilityChangeTracker $availabilityChangeTracker
     */
    public function __construct(AvailabilityChangeTracker $availabilityChangeTracker)
    {
        $this->availabilityChangeTracker = $availabilityChangeTracker;
    }

    /**
     * Report products of deleted source items.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param array $sourceItems
     * @return mixed
     */
    public function afterExecute($subject, $result, array $sourceItems)
    {
        $skus = [];
        foreach ($sourceItems as $sourceItem) {
            $skus[] = $sourceItem->getSku();
        }
        $this->availabilityChangeTracker->productsChangedBySku($skus);

        return $result;
    }
}
