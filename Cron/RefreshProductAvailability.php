<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Cron;

use GetResponse\GetResponseIntegration\Api\ProductAvailabilityChangesRepositoryInterface;
use GetResponse\GetResponseIntegration\Api\ProductAvailabilityRepositoryInterface;
use GetResponse\GetResponseIntegration\Logger\Logger;
use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityEnabledStores;
use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityQueue;
use GetResponse\GetResponseIntegration\Model\ProductAvailability\ProductRelations;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Lock\LockManagerInterface;
use Throwable;

/**
 * Cron job: checks the availability of queued products and saves the changes.
 */
class RefreshProductAvailability
{
    private const QUEUE_BATCH_SIZE = ProductAvailabilityRepositoryInterface::MAX_PAGE_SIZE;
    private const MAX_PROCESS_LIFETIME_SECONDS = 30;
    private const LOCK_NAME_PREFIX = 'getresponse_product_availability_refresh_store_';

    /** @var AvailabilityQueue */
    private $availabilityQueue;
    /** @var ProductAvailabilityChangesRepositoryInterface */
    private $productAvailabilityChangesRepository;
    /** @var ProductAvailabilityRepositoryInterface */
    private $productAvailabilityRepository;
    /** @var AvailabilityEnabledStores */
    private $availabilityEnabledStores;
    /** @var ResourceConnection */
    private $resourceConnection;
    /** @var ProductRelations */
    private $productRelations;
    /** @var LockManagerInterface */
    private $lockManager;
    /** @var Logger */
    private $logger;

    /**
     * @param AvailabilityQueue $availabilityQueue
     * @param ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository
     * @param ProductAvailabilityRepositoryInterface $productAvailabilityRepository
     * @param AvailabilityEnabledStores $availabilityEnabledStores
     * @param ResourceConnection $resourceConnection
     * @param ProductRelations $productRelations
     * @param LockManagerInterface $lockManager
     * @param Logger $logger
     */
    public function __construct(
        AvailabilityQueue $availabilityQueue,
        ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository,
        ProductAvailabilityRepositoryInterface $productAvailabilityRepository,
        AvailabilityEnabledStores $availabilityEnabledStores,
        ResourceConnection $resourceConnection,
        ProductRelations $productRelations,
        LockManagerInterface $lockManager,
        Logger $logger
    ) {
        $this->availabilityQueue = $availabilityQueue;
        $this->productAvailabilityChangesRepository = $productAvailabilityChangesRepository;
        $this->productAvailabilityRepository = $productAvailabilityRepository;
        $this->availabilityEnabledStores = $availabilityEnabledStores;
        $this->resourceConnection = $resourceConnection;
        $this->productRelations = $productRelations;
        $this->lockManager = $lockManager;
        $this->logger = $logger;
    }

    /**
     * Process one batch per enabled store in each round.
     *
     * Skip stores whose lock is held and check the time budget between rounds.
     *
     * @return void
     */
    public function execute(): void
    {
        $storeIds = $this->availabilityEnabledStores->getIds();
        $timeLimit = microtime(true) + self::MAX_PROCESS_LIFETIME_SECONDS;

        do {
            foreach ($storeIds as $key => $storeId) {
                if (false === $this->refreshBatchWithLock($storeId)) {
                    unset($storeIds[$key]);
                }
            }
        } while ($storeIds && microtime(true) < $timeLimit);
    }

    /**
     * Process one batch of a store unless another process holds its lock.
     *
     * Returns false when the store is locked or its queue is empty.
     *
     * @param int $storeId
     * @return bool
     */
    private function refreshBatchWithLock(int $storeId): bool
    {
        $lockName = self::LOCK_NAME_PREFIX . $storeId;

        if (false === $this->lockManager->lock($lockName, 0)) {
            return false;
        }

        try {
            return $this->refreshBatch($storeId);
        } finally {
            $this->lockManager->unlock($lockName);
        }
    }

    /**
     * Process one batch of a store. Returns false when its queue is empty.
     *
     * @param int $storeId
     * @return bool
     */
    private function refreshBatch(int $storeId): bool
    {
        $queued = $this->availabilityQueue->getBatch($storeId, self::QUEUE_BATCH_SIZE);

        if (empty($queued)) {
            return false;
        }

        // A changed parent changes the entries of its children, so they are queued and checked in a later batch.
        $children = array_diff($this->findChildIds($storeId, $queued), $queued);
        $salabilityChanges = $this->calculateChanges($storeId, $queued);

        // Rows written for a store disabled meanwhile are removed when it is disabled again or on the next reset.
        $db = $this->resourceConnection->getConnection();
        $db->beginTransaction();
        try {
            $this->availabilityQueue->addForStore($storeId, $children);
            $this->productAvailabilityChangesRepository->save($salabilityChanges);
            // Removed only after the result is saved, so an interrupted run leaves the queue intact.
            $this->availabilityQueue->remove($storeId, $queued);
            $db->commit();
        } catch (Throwable $exception) {
            $db->rollBack();
            throw $exception;
        }

        return true;
    }

    /**
     * Find children currently linked to the given products or recorded as salable through them.
     *
     * This includes detached children whose stored availability needs to be updated.
     *
     * @param int $storeId
     * @param int[] $parentIds
     * @return int[]
     */
    private function findChildIds(int $storeId, array $parentIds): array
    {
        $linkedChildIds = array_values($this->productRelations->getChildIdsByParentId($parentIds));

        return array_values(array_unique(array_merge(
            array_merge([], ...$linkedChildIds),
            $this->productAvailabilityChangesRepository->getProductIdsSalableThrough($storeId, $parentIds)
        )));
    }

    /**
     * Calculate salability changes for a batch.
     *
     * If the batch calculation fails, retry each product separately and log any individual failures.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return array[]
     */
    private function calculateChanges(int $storeId, array $productIds): array
    {
        try {
            return $this->compareWithStored($storeId, $productIds);
        } catch (Throwable $exception) {
            $changesPerProduct = [];
            foreach ($productIds as $productId) {
                try {
                    $changesPerProduct[] = $this->compareWithStored($storeId, [$productId]);
                } catch (Throwable $productException) {
                    $this->logger->addError('Product availability could not be calculated.', [
                        'store_id' => $storeId,
                        'product_id' => $productId,
                        'exception' => $productException
                    ]);
                }
            }

            return array_merge([], ...$changesPerProduct);
        }
    }

    /**
     * Compare current availability of products with their stored salability.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return array[]
     */
    private function compareWithStored(int $storeId, array $productIds): array
    {
        return $this->collectSalabilityChanges(
            $storeId,
            $this->productAvailabilityChangesRepository->getStoredSalabilityForProducts($storeId, $productIds),
            $this->productAvailabilityRepository->getList($storeId, $productIds)
        );
    }

    /**
     * Compare stored salability with current availability and return the rows to save.
     *
     * @param int $storeId
     * @param array<int,array<int,bool>> $stored [productId => [viaProductId => isSalable]]
     * @param \GetResponse\GetResponseIntegration\Api\ProductAvailability[] $products Current availability.
     * @return array[]
     */
    private function collectSalabilityChanges(int $storeId, array $stored, array $products): array
    {
        $salabilityChanges = [];

        foreach ($products as $product) {
            $productId = $product->getProductId();

            foreach ($product->getSalability() as $entry) {
                $viaProductId = $entry->getViaProductId();
                $isSalable = $entry->getIsSalable();
                $previous = $stored[$productId][$viaProductId] ?? null;
                unset($stored[$productId][$viaProductId]);
                if ($previous === $isSalable) {
                    continue;
                }
                $salabilityChanges[] = ['store_id' => $storeId, 'product_id' => $productId,
                    'via_product_id' => $viaProductId, 'is_salable' => (int)$isSalable];
            }
        }

        // Record missing pairs as unavailable when their last recorded state was salable.
        foreach ($stored as $productId => $remaining) {
            foreach (array_keys(array_filter($remaining)) as $viaProductId) {
                $salabilityChanges[] = ['store_id' => $storeId, 'product_id' => (int)$productId,
                    'via_product_id' => (int)$viaProductId, 'is_salable' => 0];
            }
        }

        return $salabilityChanges;
    }
}
