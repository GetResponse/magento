<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;

/**
 * Plugin on Magento\CatalogInventory\Model\Indexer\Stock: products whose stock status was reindexed.
 */
class StockIndexerPlugin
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
     * Report products reindexed from the change log ("Update by Schedule" mode).
     *
     * @param mixed $subject
     * @param mixed $result
     * @param mixed $ids
     * @return mixed
     */
    public function afterExecute($subject, $result, $ids)
    {
        $this->availabilityChangeTracker->productsChanged(is_array($ids) ? $ids : [$ids]);

        return $result;
    }

    /**
     * Report a product reindexed on save.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param mixed $id
     * @return mixed
     */
    public function afterExecuteRow($subject, $result, $id)
    {
        $this->availabilityChangeTracker->productsChanged([$id]);

        return $result;
    }

    /**
     * Report products reindexed on save, e.g. after a placed order.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param array $ids
     * @return mixed
     */
    public function afterExecuteList($subject, $result, array $ids)
    {
        $this->availabilityChangeTracker->productsChanged($ids);

        return $result;
    }
}
