<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;
use Magento\CatalogInventory\Model\Stock;

/**
 * Plugin on Magento\InventoryIndexer\Indexer\Stock\Strategy\Sync: reindexed whole stocks.
 */
class StockReindexPlugin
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
     * Reset availability change tracking after reindexing any non-default MSI stock.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param array $stockIds
     * @return mixed
     */
    public function afterExecuteList($subject, $result, array $stockIds)
    {
        // Sync::executeList() skips the default stock: its index is the legacy cataloginventory_stock_status
        // table, whose changes StockIndexerPlugin reports. A full reindex calls this method with all stocks,
        // so a shop with only the default stock would otherwise lose its change history on every full reindex.
        // The constant is used instead of DefaultStockProviderInterface, which always returns 1, because
        // a dependency on an Inventory interface could break setup:di:compile in shops without Inventory modules.
        $reindexedStockIds = array_diff(array_map('intval', $stockIds), [Stock::DEFAULT_STOCK_ID]);
        if (empty($reindexedStockIds)) {
            return $result;
        }

        $this->availabilityChangeTracker->allProductsChanged();

        return $result;
    }
}
