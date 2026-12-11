<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Controller\Api;

use GetResponse\GetResponseIntegration\Api\ProductAvailabilityRepositoryInterface;

interface ProductAvailabilityControllerInterface
{
    /**
     * Get product availability (salability) for a given store scope.
     *
     * Without updatedSince, calculate current availability for the store.
     * With updatedSince, return stored salability entries updated at or after the requested time, grouped by product.
     * An entry previously recorded as salable and since removed from the catalog is recorded as unavailable.
     * Both modes page by product ID.
     * Return HTTP 409 when availability tracking is disabled for the store.
     * Return HTTP 503 when updatedSince is provided and the store's change history is unavailable
     * or the requested time is at or before its start.
     *
     * @param int $scope Store view ID
     * @param int[] $productIds
     * @param int $pageSize
     * @param int $currentPage
     * @param int|null $updatedSince Non-negative Unix timestamp in seconds, or null for current availability.
     * @return \GetResponse\GetResponseIntegration\Api\ProductAvailability[]
     */
    public function getList(
        int $scope,
        array $productIds = [],
        int $pageSize = ProductAvailabilityRepositoryInterface::MAX_PAGE_SIZE,
        int $currentPage = 1,
        ?int $updatedSince = null
    ): array;
}
