<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Model\ProductAvailability;

use Magento\Framework\ObjectManagerInterface;
use Magento\InventoryIndexer\Model\ResourceModel\GetProductIdsBySourceItemIds;
use Magento\InventorySalesApi\Api\Data\SalesChannelInterface;
use Magento\InventorySalesApi\Model\GetAssignedSalesChannelsForStockInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The only access to MSI
 *
 * MSI services are resolved on demand so DI also works without Inventory modules.
 * Call these methods only from plugins on MSI classes, where the Inventory modules are present.
 */
class MsiGateway
{
    /** @var StoreManagerInterface */
    private $storeManager;
    /** @var ObjectManagerInterface */
    private $objectManager;

    /**
     * @param StoreManagerInterface $storeManager
     * @param ObjectManagerInterface $objectManager
     */
    public function __construct(StoreManagerInterface $storeManager, ObjectManagerInterface $objectManager)
    {
        $this->storeManager = $storeManager;
        $this->objectManager = $objectManager;
    }

    /**
     * Get product IDs for the given MSI source item IDs.
     *
     * @param int[] $sourceItemIds
     * @return array<int, int|string>
     */
    public function getProductIdsBySourceItemIds(array $sourceItemIds): array
    {
        $getProductIds = $this->objectManager->get(GetProductIdsBySourceItemIds::class);

        return $getProductIds->execute($sourceItemIds);
    }

    /**
     * Get the IDs of websites assigned to the given MSI stock.
     *
     * @param int $stockId
     * @return int[]
     */
    public function getWebsiteIdsForStock(int $stockId): array
    {
        $getAssignedSalesChannels = $this->objectManager->get(GetAssignedSalesChannelsForStockInterface::class);
        $websitesByCode = $this->storeManager->getWebsites(false, true);
        $websiteIds = [];
        foreach ($getAssignedSalesChannels->execute($stockId) as $salesChannel) {
            if ($salesChannel->getType() !== SalesChannelInterface::TYPE_WEBSITE) {
                continue;
            }
            $website = $websitesByCode[$salesChannel->getCode()] ?? null;
            if ($website !== null) {
                $websiteIds[] = (int)$website->getId();
            }
        }

        return $websiteIds;
    }
}
