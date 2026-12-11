<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;

/**
 * Plugin on Magento\InventoryIndexer\Indexer\SourceItem\Strategy\Sync: reindexed source items.
 */
class SourceItemIndexerPlugin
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
     * Report products of reindexed source items.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param array $sourceItemIds
     * @return mixed
     */
    public function afterExecuteList($subject, $result, array $sourceItemIds)
    {
        $this->availabilityChangeTracker->productsChangedByMsiSourceItemIds($sourceItemIds);

        return $result;
    }
}
