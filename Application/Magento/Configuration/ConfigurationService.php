<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Application\Magento\Configuration;

use GetResponse\GetResponseIntegration\Api\ProductAvailabilityChangesRepositoryInterface;
use GetResponse\GetResponseIntegration\Domain\Magento\FacebookAdsPixel;
use GetResponse\GetResponseIntegration\Domain\Magento\FacebookBusinessExtension;
use GetResponse\GetResponseIntegration\Domain\Magento\FacebookPixel;
use GetResponse\GetResponseIntegration\Domain\Magento\LiveSynchronization;
use GetResponse\GetResponseIntegration\Domain\Magento\ProductAvailabilitySettings;
use GetResponse\GetResponseIntegration\Domain\Magento\Repository;
use GetResponse\GetResponseIntegration\Domain\Magento\RequestValidationException;
use GetResponse\GetResponseIntegration\Domain\Magento\WebEventTracking;
use GetResponse\GetResponseIntegration\Domain\Magento\WebForm;
use Magento\Framework\App\Cache\Manager;
use Magento\Framework\App\Cache\Type\Config as ConfigCacheType;
use Magento\PageCache\Model\Cache\Type as PageCacheType;

/**
 * Apply integration settings and refresh the affected Magento caches.
 */
class ConfigurationService
{
    /** @var Repository */
    private $configurationRepository;
    /** @var ProductAvailabilityChangesRepositoryInterface */
    private $productAvailabilityChangesRepository;
    /** @var Manager */
    private $cacheManager;

    /**
     * @param Repository $configurationRepository
     * @param ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository
     * @param Manager $cacheManager
     */
    public function __construct(
        Repository $configurationRepository,
        ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository,
        Manager $cacheManager
    ) {
        $this->configurationRepository = $configurationRepository;
        $this->productAvailabilityChangesRepository = $productAvailabilityChangesRepository;
        $this->cacheManager = $cacheManager;
    }

    /**
     * Validate and save the full configuration for a store. Clear availability data if tracking is disabled.
     *
     * @param array $requestData
     * @param int $storeId
     * @return void
     * @throws RequestValidationException
     */
    public function saveFullConfiguration(array $requestData, int $storeId): void
    {
        $facebookPixel = FacebookPixel::createFromRequest($requestData);
        $facebookAdsPixel = FacebookAdsPixel::createFromRequest($requestData);
        $facebookBusinessExtension = FacebookBusinessExtension::createFromRequest($requestData);
        $webForm = WebForm::createFromRequest($requestData);
        $webEventTracking = WebEventTracking::createFromRequest($requestData);
        $liveSynchronization = LiveSynchronization::createFromRequest($requestData);
        $productAvailability = ProductAvailabilitySettings::createFromRequest($requestData);

        $this->configurationRepository->saveFacebookPixelSnippet($facebookPixel, $storeId);
        $this->configurationRepository->saveFacebookAdsPixelSnippet($facebookAdsPixel, $storeId);
        $this->configurationRepository->saveFacebookBusinessExtensionSnippet($facebookBusinessExtension, $storeId);
        $this->configurationRepository->saveWebformSettings($webForm, $storeId);
        $this->configurationRepository->saveWebEventTracking($webEventTracking, $storeId);
        $this->configurationRepository->saveLiveSynchronization($liveSynchronization, $storeId);
        $this->configurationRepository->saveProductAvailability($productAvailability, $storeId);

        $this->cacheManager->clean([ConfigCacheType::TYPE_IDENTIFIER, PageCacheType::TYPE_IDENTIFIER]);

        $this->afterProductAvailabilitySettingsSaved($productAvailability, $storeId);
    }

    /**
     * Update a store's availability settings and clear its availability data when tracking is disabled.
     *
     * @param ProductAvailabilitySettings $settings
     * @param int $storeId
     * @return void
     */
    public function saveProductAvailability(ProductAvailabilitySettings $settings, int $storeId): void
    {
        $this->configurationRepository->saveProductAvailability($settings, $storeId);
        $this->cacheManager->clean([ConfigCacheType::TYPE_IDENTIFIER]);

        $this->afterProductAvailabilitySettingsSaved($settings, $storeId);
    }

    /**
     * Reset the integration settings and availability data for the given stores.
     *
     * @param int[] $storeIds
     * @return void
     */
    public function clearConfiguration(array $storeIds): void
    {
        try {
            foreach ($storeIds as $storeId) {
                $this->configurationRepository->clearConfiguration($storeId);
            }
        } finally {
            $this->cacheManager->clean([ConfigCacheType::TYPE_IDENTIFIER, PageCacheType::TYPE_IDENTIFIER]);
        }

        foreach ($storeIds as $storeId) {
            $this->productAvailabilityChangesRepository->clear($storeId);
        }
    }

    /**
     * Clear the store's availability changes when tracking is disabled, or start collecting them when enabled.
     *
     * @param ProductAvailabilitySettings $settings
     * @param int $storeId
     * @return void
     */
    private function afterProductAvailabilitySettingsSaved(ProductAvailabilitySettings $settings, int $storeId): void
    {
        if (false === $settings->isEnabled()) {
            $this->productAvailabilityChangesRepository->clear($storeId);
        } else {
            $this->productAvailabilityChangesRepository->initChangesSinceFlagIfMissing($storeId);
        }
    }
}
