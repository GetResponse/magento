<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Api;

/**
 * Stores the latest recorded salability for each product and purchase path per store.
 *
 * A product can be sold on its own or through a configurable parent.
 */
interface ProductAvailabilityChangesRepositoryInterface
{
    /**
     * Check whether the requested timestamp is strictly after the start of the store's change history.
     *
     * @param int $storeId
     * @param int $unixTime
     * @return bool
     */
    public function isAvailableSince(int $storeId, int $unixTime): bool;

    /**
     * Set the start of the store's change history if it has no timestamp yet.
     *
     * @param int $storeId
     * @return void
     */
    public function initChangesSinceFlagIfMissing(int $storeId): void;

    /**
     * Return products with stored salability entries updated at or after the given time.
     *
     * @param int $storeId
     * @param int $changedSince
     * @param int[] $productIds
     * @param int $pageSize
     * @param int $currentPage
     * @return \GetResponse\GetResponseIntegration\Api\ProductAvailability[]
     */
    public function getChangedSince(
        int $storeId,
        int $changedSince,
        array $productIds,
        int $pageSize,
        int $currentPage
    ): array;

    /**
     * Get the latest salability recorded in the changes table for the given products.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return array<int, array<int, bool>> [productId => [viaProductId => isSalable]]
     */
    public function getStoredSalabilityForProducts(int $storeId, array $productIds): array;

    /**
     * Get products stored as salable through the given products.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return int[]
     */
    public function getProductIdsSalableThrough(int $storeId, array $productIds): array;

    /**
     * Save new or changed salability, with the current time as the time of the change.
     *
     * @param array[] $productAvailabilityRows
     * @return void
     */
    public function save(array $productAvailabilityRows): void;

    /**
     * Start a new change history for a store and clear its stored changes and queue.
     *
     * @param int $storeId
     * @return void
     */
    public function clear(int $storeId): void;

    /**
     * Start a new change history and clear the queue for all stores.
     *
     * @return void
     */
    public function reset(): void;
}
