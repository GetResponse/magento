<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Model\ProductAvailability;

use Magento\Framework\App\ResourceConnection;

/**
 * Products waiting for an availability check, per store.
 */
class AvailabilityQueue
{
    public const TABLE = 'getresponse_product_availability_queue';

    private const INSERT_CHUNK = 250;
    private const CLEAR_CHUNK = 5000;

    /** @var ResourceConnection */
    private $resourceConnection;
    /** @var AvailabilityEnabledStores */
    private $availabilityEnabledStores;

    /**
     * @param ResourceConnection $resourceConnection
     * @param AvailabilityEnabledStores $availabilityEnabledStores
     */
    public function __construct(
        ResourceConnection $resourceConnection,
        AvailabilityEnabledStores $availabilityEnabledStores
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->availabilityEnabledStores = $availabilityEnabledStores;
    }

    /**
     * Add products to the queue of every enabled store, or only of the stores of the given websites.
     *
     * @param array $productIds
     * @param array $websiteIds
     * @return void
     */
    public function add(array $productIds, array $websiteIds = []): void
    {
        $productIds = array_unique(array_map('intval', $productIds));

        if (empty($productIds)) {
            return;
        }

        foreach ($this->availabilityEnabledStores->getIds($websiteIds) as $storeId) {
            $this->addForStore($storeId, $productIds);
        }
    }

    /**
     * Add products to the queue of one store.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return void
     */
    public function addForStore(int $storeId, array $productIds): void
    {
        // Sort product IDs to reduce deadlocks between concurrent queue writes for the same store.
        sort($productIds);

        foreach (array_chunk($productIds, self::INSERT_CHUNK) as $chunk) {
            $queueEntries = [];
            foreach ($chunk as $productId) {
                $queueEntries[] = ['store_id' => $storeId, 'product_id' => $productId];
            }
            // A product already in the queue stays as it is.
            $this->resourceConnection->getConnection()
                ->insertOnDuplicate($this->table(), $queueEntries, ['product_id']);
        }
    }

    /**
     * Read up to the requested number of queued product IDs for a store in ascending product ID order.
     *
     * @param int $storeId
     * @param int $size
     * @return int[]
     */
    public function getBatch(int $storeId, int $size): array
    {
        $db = $this->resourceConnection->getConnection();

        $select = $db->select()
            ->from($this->table(), 'product_id')
            ->where('store_id = ?', $storeId)
            ->order('product_id')
            ->limit($size);

        return array_map('intval', $db->fetchCol($select));
    }

    /**
     * Remove the given products from the store's queue.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return void
     */
    public function remove(int $storeId, array $productIds): void
    {
        if ($productIds) {
            $this->resourceConnection->getConnection()->delete(
                $this->table(),
                ['store_id = ?' => $storeId, 'product_id IN (?)' => $productIds]
            );
        }
    }

    /**
     * Empty the queue of one store, or of all stores.
     *
     * @param int|null $storeId
     * @return void
     */
    public function clear(?int $storeId = null): void
    {
        $db = $this->resourceConnection->getConnection();

        // phpcs:ignore Magento2.SQL.RawQuery -- the query builder has no DELETE with ORDER BY and LIMIT.
        $sql = 'DELETE FROM ' . $db->quoteIdentifier($this->table())
            . ($storeId === null ? '' : ' WHERE store_id = ' . $storeId)
            . ' ORDER BY store_id, product_id LIMIT ' . self::CLEAR_CHUNK;

        // Short deletes, so that a large queue does not block shop operations adding to it.
        do {
            $deleted = $db->query($sql)->rowCount();
        } while ($deleted >= self::CLEAR_CHUNK);
    }

    /**
     * Name of the table with its prefix.
     *
     * @return string
     */
    private function table(): string
    {
        return $this->resourceConnection->getTableName(self::TABLE);
    }
}
