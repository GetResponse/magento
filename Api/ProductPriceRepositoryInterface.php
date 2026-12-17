<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Api;

use Magento\Framework\Api\SearchCriteriaInterface;

interface ProductPriceRepositoryInterface
{
    /**
     * Get product prices.
     *
     * @param SearchCriteriaInterface $searchCriteria
     * @return \GetResponse\GetResponseIntegration\Api\ProductPrice[]
     */
    public function getList(SearchCriteriaInterface $searchCriteria): array;

    /**
     * Get prices for product IDs in a store.
     *
     * @param int $storeId
     * @param int[] $productIds
     * @return \GetResponse\GetResponseIntegration\Api\ProductPrice[]
     */
    public function getByProductIds(int $storeId, array $productIds): array;
}
