<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Api\Controller;

use GetResponse\GetResponseIntegration\Api\ProductAvailabilityChangesRepositoryInterface;
use GetResponse\GetResponseIntegration\Api\ProductAvailabilityRepositoryInterface;
use GetResponse\GetResponseIntegration\Controller\Api\ProductAvailabilityControllerInterface;
use GetResponse\GetResponseIntegration\Domain\Magento\Repository;
use GetResponse\GetResponseIntegration\Helper\MagentoStore;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Phrase;
use Magento\Framework\Webapi\Exception as WebapiException;

class ProductAvailabilityController extends ApiController implements ProductAvailabilityControllerInterface
{
    public const DISABLED_ERROR_CODE = 'PRODUCT_AVAILABILITY_DISABLED';
    public const CHANGES_UNAVAILABLE_ERROR_CODE = 'AVAILABILITY_CHANGES_UNAVAILABLE';
    private const HTTP_CONFLICT = 409;
    private const HTTP_SERVICE_UNAVAILABLE = 503;

    /** @var ProductAvailabilityRepositoryInterface */
    private $productAvailabilityRepository;
    /** @var Repository */
    private $configurationRepository;
    /** @var ProductAvailabilityChangesRepositoryInterface */
    private $productAvailabilityChangesRepository;

    /**
     * @param MagentoStore $magentoStore
     * @param ProductAvailabilityRepositoryInterface $productAvailabilityRepository
     * @param Repository $configurationRepository
     * @param ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository
     */
    public function __construct(
        MagentoStore $magentoStore,
        ProductAvailabilityRepositoryInterface $productAvailabilityRepository,
        Repository $configurationRepository,
        ProductAvailabilityChangesRepositoryInterface $productAvailabilityChangesRepository
    ) {
        parent::__construct($magentoStore);
        $this->productAvailabilityRepository = $productAvailabilityRepository;
        $this->configurationRepository = $configurationRepository;
        $this->productAvailabilityChangesRepository = $productAvailabilityChangesRepository;
    }

    /**
     * @inheritdoc
     */
    public function getList(
        int $scope,
        array $productIds = [],
        int $pageSize = ProductAvailabilityRepositoryInterface::MAX_PAGE_SIZE,
        int $currentPage = 1,
        ?int $updatedSince = null
    ): array {
        $this->verifyScope($scope);

        if (false === $this->configurationRepository->getProductAvailability($scope)->isEnabled()) {
            throw new WebapiException(
                new Phrase('Product availability handling is disabled.'),
                self::DISABLED_ERROR_CODE,
                self::HTTP_CONFLICT
            );
        }

        if ($updatedSince === null) {
            return $this->productAvailabilityRepository->getList($scope, $productIds, $pageSize, $currentPage);
        }

        if ($updatedSince < 0) {
            throw new InputException(new Phrase('Invalid updatedSince. Expected a Unix timestamp in seconds.'));
        }

        if (false === $this->productAvailabilityChangesRepository->isAvailableSince($scope, $updatedSince)) {
            throw new WebapiException(
                new Phrase('Availability changes are not available for this timestamp.'),
                self::CHANGES_UNAVAILABLE_ERROR_CODE,
                self::HTTP_SERVICE_UNAVAILABLE
            );
        }

        return $this->productAvailabilityChangesRepository
            ->getChangedSince($scope, $updatedSince, $productIds, $pageSize, $currentPage);
    }
}
