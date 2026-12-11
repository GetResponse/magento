<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Setup\Patch\Data;

use GetResponse\GetResponseIntegration\Api\ProductAvailabilityChangesRepositoryInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

/**
 * Prepare the plugin to track product availability changes.
 */
class InitializeProductAvailabilityChanges implements DataPatchInterface
{
    /** @var ProductAvailabilityChangesRepositoryInterface */
    private $productAvailabilityChangesRepository;

    /**
     * @param ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository
     */
    public function __construct(ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository)
    {
        $this->productAvailabilityChangesRepository = $productAvailabilityChangesRepository;
    }

    /**
     * @inheritdoc
     */
    public function apply(): self
    {
        $this->productAvailabilityChangesRepository->reset();

        return $this;
    }

    /**
     * @inheritdoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritdoc
     */
    public function getAliases(): array
    {
        return [];
    }
}
