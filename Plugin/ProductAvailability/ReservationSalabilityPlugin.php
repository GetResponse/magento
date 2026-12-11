<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Plugin\ProductAvailability;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;
use Magento\CatalogInventory\Model\Stock;

/**
 * Plugin on Magento\InventoryIndexer\Model\Queue\UpdateIndexSalabilityStatus: salability after a reservation.
 */
class ReservationSalabilityPlugin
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
     * Report products whose salability was updated after a reservation, e.g. a placed order.
     *
     * @param mixed $subject
     * @param array $result
     * @param mixed $reservation
     * @return array
     */
    public function afterExecute($subject, array $result, $reservation): array
    {
        $stockId = (int)$reservation->getStock();
        // MSI 1.2.0 skips its default stock in the change result. Recheck the input SKUs there too.
        $skus = $stockId === Stock::DEFAULT_STOCK_ID ? $reservation->getSkus() : array_keys($result);
        $this->availabilityChangeTracker->productsChangedBySkuForMsiStock($skus, $stockId);

        return $result;
    }
}
