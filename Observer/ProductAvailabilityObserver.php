<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Observer;

use GetResponse\GetResponseIntegration\Model\ProductAvailability\AvailabilityChangeTracker;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Reports product, import and stock configuration changes that can affect product availability.
 */
class ProductAvailabilityObserver implements ObserverInterface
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
     * Queue affected products or reset availability change tracking, depending on the Magento event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $event = $observer->getEvent();

        switch ($event->getName()) {
            case 'catalog_product_save_commit_after':
            case 'catalog_product_delete_commit_after':
                $product = $event->getData('product');
                if ($product instanceof ProductInterface) {
                    $this->availabilityChangeTracker->productsChanged([$product->getId()]);
                }
                break;
            case 'catalog_product_import_bunch_save_after':
                $skus = array_column((array)$event->getData('bunch'), 'sku');
                $this->availabilityChangeTracker->productsChangedBySku($skus);
                break;
            case 'catalog_product_import_bunch_delete_commit_before':
                // The event after the commit has no product IDs in older versions (e.g. 2.4.0), and SKUs are gone.
                $this->availabilityChangeTracker->productsChanged((array)$event->getData('ids_to_delete'));
                break;
            case 'catalog_product_to_website_change':
                $this->availabilityChangeTracker->productsChanged((array)$event->getData('products'));
                break;
            case 'admin_system_config_changed_section_cataloginventory':
                // The event comes with every save of the section, also when no setting changed.
                if ($event->getData('changed_paths')) {
                    $this->availabilityChangeTracker->allProductsChanged();
                }
                break;
            case 'inventory_stock_save_commit_after':
                $this->availabilityChangeTracker->allProductsChanged();
                break;
        }
    }
}
