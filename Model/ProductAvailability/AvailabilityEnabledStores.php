<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Model\ProductAvailability;

use GetResponse\GetResponseIntegration\Domain\Magento\ProductAvailabilitySettings;
use GetResponse\GetResponseIntegration\Helper\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Stores with availability processing enabled.
 */
class AvailabilityEnabledStores
{
    /** @var StoreManagerInterface */
    private $storeManager;
    /** @var ScopeConfigInterface */
    private $scopeConfig;
    /** @var SerializerInterface */
    private $serializer;

    /**
     * @param StoreManagerInterface $storeManager
     * @param ScopeConfigInterface $scopeConfig
     * @param SerializerInterface $serializer
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        ScopeConfigInterface $scopeConfig,
        SerializerInterface $serializer
    ) {
        $this->storeManager = $storeManager;
        $this->scopeConfig = $scopeConfig;
        $this->serializer = $serializer;
    }

    /**
     * Get IDs of store views with availability tracking enabled, optionally limited to the given websites.
     *
     * @param int[] $websiteIds
     * @return int[]
     */
    public function getIds(array $websiteIds = []): array
    {
        $websiteIds = array_map('intval', $websiteIds);
        $ids = [];

        foreach ($this->storeManager->getStores() as $store) {
            if ($websiteIds && !in_array((int)$store->getWebsiteId(), $websiteIds, true)) {
                continue;
            }

            // Magento returns the ID as a string, and callers with strict types expect an integer.
            $storeId = (int)$store->getId();
            $productAvailabilityConfig = $this->scopeConfig->getValue(
                Config::CONFIG_PRODUCT_AVAILABILITY,
                ScopeInterface::SCOPE_STORES,
                $storeId
            );

            if (empty($productAvailabilityConfig)) {
                continue;
            }

            $productAvailabilitySettings = ProductAvailabilitySettings::createFromRepository(
                $this->serializer->unserialize($productAvailabilityConfig)
            );

            if ($productAvailabilitySettings->isEnabled()) {
                $ids[] = $storeId;
            }
        }

        return $ids;
    }
}
