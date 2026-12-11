<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Model\ProductAvailability;

use GetResponse\GetResponseIntegration\Api\ProductAvailabilityChangesRepositoryInterface;
use GetResponse\GetResponseIntegration\Logger\Logger;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\DeadlockException;
use Throwable;

/**
 * Entry point for plugins and observers: records which products may have changed their availability.
 */
class AvailabilityChangeTracker
{
    private const PRODUCT_LOOKUP_BATCH_SIZE = 250;

    /** @var AvailabilityQueue */
    private $availabilityQueue;
    /** @var ProductAvailabilityChangesRepositoryInterface */
    private $productAvailabilityChangesRepository;
    /** @var AvailabilityEnabledStores */
    private $availabilityEnabledStores;
    /** @var MsiGateway */
    private $msiGateway;
    /** @var ProductCollectionFactory */
    private $productCollectionFactory;
    /** @var ResourceConnection */
    private $resourceConnection;
    /** @var Logger */
    private $logger;

    /**
     * @param AvailabilityQueue $availabilityQueue
     * @param ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository
     * @param AvailabilityEnabledStores $availabilityEnabledStores
     * @param MsiGateway $msiGateway
     * @param ProductCollectionFactory $productCollectionFactory
     * @param ResourceConnection $resourceConnection
     * @param Logger $logger
     */
    public function __construct(
        AvailabilityQueue $availabilityQueue,
        ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository,
        AvailabilityEnabledStores $availabilityEnabledStores,
        MsiGateway $msiGateway,
        ProductCollectionFactory $productCollectionFactory,
        ResourceConnection $resourceConnection,
        Logger $logger
    ) {
        $this->availabilityQueue = $availabilityQueue;
        $this->productAvailabilityChangesRepository = $productAvailabilityChangesRepository;
        $this->availabilityEnabledStores = $availabilityEnabledStores;
        $this->msiGateway = $msiGateway;
        $this->productCollectionFactory = $productCollectionFactory;
        $this->resourceConnection = $resourceConnection;
        $this->logger = $logger;
    }

    /**
     * Queue the given products for availability checks in enabled stores, optionally limited to the given websites.
     *
     * @param array $productIds
     * @param array $websiteIds
     * @return void
     */
    public function productsChanged(array $productIds, array $websiteIds = []): void
    {
        $this->safely(function () use ($productIds, $websiteIds) {
            $this->availabilityQueue->add($productIds, $websiteIds);
        });
    }

    /**
     * Queue products with the given SKUs in all enabled stores.
     *
     * @param array $skus
     * @return void
     */
    public function productsChangedBySku(array $skus): void
    {
        $this->safely(function () use ($skus) {
            $this->queueProductsBySku($skus);
        });
    }

    /**
     * Queue products with the given SKUs in enabled stores of websites assigned to the MSI stock.
     *
     * @param array $skus
     * @param int $stockId
     * @return void
     */
    public function productsChangedBySkuForMsiStock(array $skus, int $stockId): void
    {
        if (empty($skus)) {
            return;
        }

        $this->safely(function () use ($skus, $stockId) {
            $websiteIds = $this->msiGateway->getWebsiteIdsForStock($stockId);
            if ($websiteIds) {
                $this->queueProductsBySku($skus, $websiteIds);
            }
        });
    }

    /**
     * Queue products identified by MSI source item IDs.
     *
     * @param array $sourceItemIds
     * @return void
     */
    public function productsChangedByMsiSourceItemIds(array $sourceItemIds): void
    {
        if (empty($sourceItemIds)) {
            return;
        }

        $this->safely(function () use ($sourceItemIds) {
            $productIds = $this->msiGateway->getProductIdsBySourceItemIds($sourceItemIds);
            $this->availabilityQueue->add($productIds);
        });
    }

    /**
     * Reset availability change tracking after a change that can affect the entire catalog.
     *
     * @return void
     */
    public function allProductsChanged(): void
    {
        $this->safely(function () {
            $this->productAvailabilityChangesRepository->reset();
        });
    }

    /**
     * Add products with the given SKUs to the queue, optionally restricted to the given websites.
     *
     * @param array $skus
     * @param array $websiteIds
     * @return void
     */
    private function queueProductsBySku(array $skus, array $websiteIds = []): void
    {
        // Convert numeric SKUs to strings so Magento compares them as text.
        $skus = array_unique(array_map('strval', $skus));

        foreach (array_chunk($skus, self::PRODUCT_LOOKUP_BATCH_SIZE) as $chunk) {
            $products = $this->productCollectionFactory->create();
            $products->addFieldToFilter('sku', ['in' => $chunk]);
            $this->availabilityQueue->add($products->getAllIds(), $websiteIds);
        }
    }

    /**
     * Run the callback if any store has availability tracking enabled.
     *
     * Log failures and rethrow deadlocks detected during the caller's transaction.
     *
     * @param callable $work
     * @return void
     */
    private function safely(callable $work): void
    {
        try {
            // Most shops have availability processing disabled; they pay only for this check.
            if (!$this->availabilityEnabledStores->getIds()) {
                return;
            }
            $work();
        } catch (Throwable $exception) {
            $this->logger->addError($exception->getMessage(), ['exception' => $exception]);
            // A deadlock has already rolled back the caller's transaction, so the caller must see it.
            if ($exception instanceof DeadlockException
                && $this->resourceConnection->getConnection()->getTransactionLevel() > 0) {
                throw $exception;
            }
        }
    }
}
