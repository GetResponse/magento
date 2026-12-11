<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Repository;

use GetResponse\GetResponseIntegration\Api\ProductAvailability;
use GetResponse\GetResponseIntegration\Api\ProductAvailabilityChangesRepositoryInterface;
use GetResponse\GetResponseIntegration\Api\ProductAvailabilityEntry;
use GetResponse\GetResponseIntegration\Api\ProductAvailabilityRepositoryInterface;
use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityQueue;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\FlagManager;
use Magento\Store\Model\StoreManagerInterface;

class ProductAvailabilityChangesRepository implements ProductAvailabilityChangesRepositoryInterface
{
    public const TABLE = 'getresponse_product_availability_changes';
    /** Prefix for flags that store the start of availability change history for each store. */
    public const STORE_SINCE_FLAG_PREFIX = 'getresponse_product_availability_changes_since_store_';

    private const SAVE_CHUNK = 250;
    private const CLEAR_CHUNK = 5000;

    /** @var ResourceConnection */
    private $resourceConnection;
    /** @var FlagManager */
    private $flagManager;
    /** @var AvailabilityQueue */
    private $availabilityQueue;
    /** @var StoreManagerInterface */
    private $storeManager;

    /**
     * @param ResourceConnection $resourceConnection
     * @param FlagManager $flagManager
     * @param AvailabilityQueue $availabilityQueue
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        ResourceConnection $resourceConnection,
        FlagManager $flagManager,
        AvailabilityQueue $availabilityQueue,
        StoreManagerInterface $storeManager
    ) {
        $this->resourceConnection = $resourceConnection;
        $this->flagManager = $flagManager;
        $this->availabilityQueue = $availabilityQueue;
        $this->storeManager = $storeManager;
    }

    /**
     * @inheritdoc
     */
    public function isAvailableSince(int $storeId, int $unixTime): bool
    {
        $historyStart = $this->flagManager->getFlagData($this->historyFlag($storeId));

        return $historyStart !== null && $unixTime > (int)$historyStart;
    }

    /**
     * @inheritdoc
     */
    public function initChangesSinceFlagIfMissing(int $storeId): void
    {
        $flagCode = $this->historyFlag($storeId);
        if ($this->flagManager->getFlagData($flagCode) === null) {
            $this->flagManager->saveFlag($flagCode, time());
        }
    }

    /**
     * @inheritdoc
     */
    public function getChangedSince(
        int $storeId,
        int $changedSince,
        array $productIds,
        int $pageSize,
        int $currentPage
    ): array {
        $db = $this->resourceConnection->getConnection();
        $maxPageSize = ProductAvailabilityRepositoryInterface::MAX_PAGE_SIZE;
        $pageSize = ($pageSize > 0) ? min($pageSize, $maxPageSize) : $maxPageSize;
        $currentPage = ($currentPage > 0) ? $currentPage : 1;

        $productIdsQuery = $db->select()
            ->distinct()
            ->from($this->table(), 'product_id')
            ->where('store_id = ?', $storeId)
            ->where('updated_at >= ?', $changedSince)
            ->order('product_id')
            ->limit($pageSize, ($currentPage - 1) * $pageSize);

        if ($productIds) {
            $productIdsQuery->where('product_id IN (?)', array_map('intval', $productIds));
        }

        $changedProductIds = $db->fetchCol($productIdsQuery);

        if (empty($changedProductIds)) {
            return [];
        }

        $changedPairs = $db->fetchAll(
            $db->select()
                ->from($this->table(), ['product_id', 'via_product_id', 'is_salable'])
                ->where('store_id = ?', $storeId)
                ->where('updated_at >= ?', $changedSince)
                ->where('product_id IN (?)', $changedProductIds)
                ->order(['product_id', 'via_product_id'])
        );

        $salabilityByProductId = [];

        foreach ($changedPairs as $changedPair) {
            $salabilityByProductId[(int)$changedPair['product_id']][] = new ProductAvailabilityEntry(
                (int)$changedPair['via_product_id'],
                (bool)$changedPair['is_salable']
            );
        }

        $productAvailabilities = [];
        foreach ($changedProductIds as $productId) {
            $productAvailabilities[] = new ProductAvailability(
                (int)$productId,
                $salabilityByProductId[(int)$productId] ?? []
            );
        }

        return $productAvailabilities;
    }

    /**
     * @inheritdoc
     */
    public function getStoredSalabilityForProducts(int $storeId, array $productIds): array
    {
        $db = $this->resourceConnection->getConnection();

        $salabilityRows = $db->fetchAll(
            $db->select()
                ->from($this->table(), ['product_id', 'via_product_id', 'is_salable'])
                ->where('store_id = ?', $storeId)
                ->where('product_id IN (?)', $productIds)
        );

        $salability = [];
        foreach ($salabilityRows as $salabilityRow) {
            $productId = (int)$salabilityRow['product_id'];
            $viaProductId = (int)$salabilityRow['via_product_id'];
            $salability[$productId][$viaProductId] = (bool)$salabilityRow['is_salable'];
        }

        return $salability;
    }

    /**
     * @inheritdoc
     */
    public function getProductIdsSalableThrough(int $storeId, array $productIds): array
    {
        $db = $this->resourceConnection->getConnection();
        $select = $db->select()
            ->from($this->table(), 'product_id')
            ->where('store_id = ?', $storeId)
            ->where('is_salable = 1')
            ->where('via_product_id IN (?)', $productIds);

        return array_map('intval', $db->fetchCol($select));
    }

    /**
     * @inheritdoc
     */
    public function save(array $productAvailabilityRows): void
    {
        if (empty($productAvailabilityRows)) {
            return;
        }

        $db = $this->resourceConnection->getConnection();
        $updatedAt = time();

        foreach (array_chunk($productAvailabilityRows, self::SAVE_CHUNK) as $chunk) {
            foreach ($chunk as $index => $productAvailabilityRow) {
                $chunk[$index]['updated_at'] = $updatedAt;
            }
            $db->insertOnDuplicate($this->table(), $chunk, ['is_salable', 'updated_at']);
        }
    }

    /**
     * @inheritdoc
     */
    public function clear(int $storeId): void
    {
        $this->flagManager->saveFlag($this->historyFlag($storeId), time());
        $this->availabilityQueue->clear($storeId);
        $this->deleteRows($storeId);
    }

    /**
     * @inheritdoc
     */
    public function reset(): void
    {
        $historyStart = time();
        foreach ($this->storeManager->getStores() as $store) {
            $this->flagManager->saveFlag($this->historyFlag((int)$store->getId()), $historyStart);
        }

        $this->availabilityQueue->clear();
        $this->deleteRows(null);
    }

    /**
     * Delete rows in chunks.
     *
     * @param int|null $storeId
     * @return void
     */
    private function deleteRows(?int $storeId): void
    {
        $db = $this->resourceConnection->getConnection();
        // phpcs:ignore Magento2.SQL.RawQuery -- the query builder has no DELETE with ORDER BY and LIMIT.
        $sql = 'DELETE FROM ' . $db->quoteIdentifier($this->table())
            . ($storeId === null ? '' : ' WHERE store_id = ' . $storeId)
            . ' ORDER BY store_id, product_id, via_product_id LIMIT ' . self::CLEAR_CHUNK;

        do {
            $deleted = $db->query($sql)->rowCount();
        } while ($deleted >= self::CLEAR_CHUNK);
    }

    /**
     * Code of the flag that stores the start of a store's change history.
     *
     * @param int $storeId
     * @return string
     */
    private function historyFlag(int $storeId): string
    {
        return self::STORE_SINCE_FLAG_PREFIX . $storeId;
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
