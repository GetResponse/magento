<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;

/**
 * Plugin on Magento\Catalog\Model\Product\Action: mass update of product attributes.
 */
class ProductActionPlugin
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
     * Report products after a mass update of their status or visibility.
     *
     * @param mixed $subject
     * @param mixed $result
     * @param mixed $productIds
     * @param mixed $attributes
     * @return mixed
     */
    public function afterUpdateAttributes($subject, $result, $productIds, $attributes)
    {
        if (is_array($productIds) && is_array($attributes)
            && (isset($attributes['status']) || isset($attributes['visibility']))) {
            $this->availabilityChangeTracker->productsChanged($productIds);
        }

        return $result;
    }
}
