<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;
use Magento\Catalog\Api\Data\ProductInterface;

/**
 * Tracks changes to configurable product links.
 */
class ConfigurableChildrenPlugin
{
    /** @var AvailabilityChangeTracker */
    private $availabilityChangeTracker;

    /**
     * @param AvailabilityChangeTracker $availabilityChangeTracker
     */
    public function __construct(AvailabilityChangeTracker $availabilityChangeTracker)
    {
        $this->availabilityChangeTracker = $availabilityChangeTracker;
    }

    /**
     * Queue the configurable parent after Magento saves its variant links.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param mixed $parent
     * @param array $productIds
     * @return mixed
     */
    public function afterSaveProducts($subject, $result, $parent, array $productIds)
    {
        if ($parent instanceof ProductInterface) {
            $this->availabilityChangeTracker->productsChanged([$parent->getId()]);
        }

        return $result;
    }
}
