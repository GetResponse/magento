<?php

declare(strict_types=1);

namespace GetResponse\GetResponseIntegration\Api\Controller;

use GetResponse\GetResponseIntegration\Api\PlatformVersionProvider;
use GetResponse\GetResponseIntegration\Application\Magento\Configuration\ConfigurationService;
use GetResponse\GetResponseIntegration\Controller\Api\ConfigurationControllerInterface;
use GetResponse\GetResponseIntegration\Domain\Magento\FacebookAdsPixel;
use GetResponse\GetResponseIntegration\Domain\Magento\FacebookBusinessExtension;
use GetResponse\GetResponseIntegration\Domain\Magento\FacebookPixel;
use GetResponse\GetResponseIntegration\Domain\Magento\LiveSynchronization;
use GetResponse\GetResponseIntegration\Domain\Magento\ProductAvailabilitySettings;
use GetResponse\GetResponseIntegration\Domain\Magento\Repository;
use GetResponse\GetResponseIntegration\Domain\Magento\RequestValidationException;
use GetResponse\GetResponseIntegration\Domain\Magento\WebEventTracking;
use GetResponse\GetResponseIntegration\Domain\Magento\WebForm;
use GetResponse\GetResponseIntegration\Domain\SharedKernel\Scope;
use GetResponse\GetResponseIntegration\Helper\MagentoStore;
use GetResponse\GetResponseIntegration\Presenter\Api\ConfigurationPresenter;
use GetResponse\GetResponseIntegration\Presenter\Api\Section\General;
use GetResponse\GetResponseIntegration\Presenter\Api\Section\Store;
use Magento\Framework\Phrase;
use Magento\Framework\Webapi\Exception as WebapiException;
use Magento\Framework\Webapi\Rest\Request;

class ConfigurationController extends ApiController implements ConfigurationControllerInterface
{
    /** @var Repository */
    protected $repository;
    /** @var Request */
    private $request;
    /** @var PlatformVersionProvider */
    private $platformVersionProvider;
    /** @var ConfigurationService */
    private $configurationService;

    /**
     * @param Repository $repository
     * @param MagentoStore $magentoStore
     * @param Request $request
     * @param PlatformVersionProvider $platformVersionProvider
     * @param ConfigurationService $configurationService
     */
    public function __construct(
        Repository $repository,
        MagentoStore $magentoStore,
        Request $request,
        PlatformVersionProvider $platformVersionProvider,
        ConfigurationService $configurationService
    ) {
        parent::__construct($magentoStore);
        $this->repository = $repository;
        $this->request = $request;
        $this->platformVersionProvider = $platformVersionProvider;
        $this->configurationService = $configurationService;
    }

    /**
     * Handle list.
     *
     * @return ConfigurationPresenter
     */
    public function list(): ConfigurationPresenter
    {
        $stores = [];

        foreach ($this->magentoStore->getMagentoStores() as $storeId => $storeName) {
            $scope = Scope::createFromStoreId($storeId);
            $stores[] = $this->createStore($scope);
        }

        return new ConfigurationPresenter(
            new General(
                $this->platformVersionProvider->getPluginVersion(),
                $this->platformVersionProvider->getMagentoVersion(),
                $this->platformVersionProvider->getPhpVersion()
            ),
            $stores
        );
    }

    /**
     * Handle delete.
     *
     * @return void
     */
    public function delete(): void
    {
        $storeIds = array_map('intval', array_keys($this->magentoStore->getMagentoStores()));
        $this->configurationService->clearConfiguration($storeIds);
    }

    /**
     * Handle update.
     *
     * @param string $scope
     * @return void
     * @throws WebapiException
     */
    public function update(string $scope): void
    {
        try {
            $scope = (int) $scope;
            $this->verifyScope($scope);

            $this->configurationService->saveFullConfiguration($this->request->getBodyParams(), $scope);
        } catch (RequestValidationException $e) {
            throw new WebapiException(new Phrase($e->getMessage()));
        }
    }

    /**
     * Update only availability settings without overwriting other configuration.
     *
     * @param int $scope
     * @return void
     * @throws WebapiException
     */
    public function updateProductAvailability(int $scope): void
    {
        $this->verifyScope($scope);

        try {
            $settings = ProductAvailabilitySettings::createFromRequest($this->request->getBodyParams());
            $this->configurationService->saveProductAvailability($settings, $scope);
        } catch (RequestValidationException $e) {
            throw new WebapiException(new Phrase($e->getMessage()));
        }
    }

    /**
     * Create store.
     *
     * @param Scope $scope
     */
    private function createStore(Scope $scope): Store
    {
        return new Store(
            $scope,
            FacebookPixel::createFromRepository(
                $this->repository->getFacebookPixelSnippet($scope->getScopeId())
            ),
            FacebookAdsPixel::createFromRepository(
                $this->repository->getFacebookAdsPixelSnippet($scope->getScopeId())
            ),
            FacebookBusinessExtension::createFromRepository(
                $this->repository->getFacebookBusinessExtensionSnippet($scope->getScopeId())
            ),
            WebForm::createFromRepository(
                $this->repository->getWebformSettings($scope->getScopeId())
            ),
            WebEventTracking::createFromRepository(
                $this->repository->getWebEventTracking($scope->getScopeId())
            ),
            LiveSynchronization::createFromRepository(
                $this->repository->getLiveSynchronization($scope->getScopeId())
            ),
            $this->repository->getProductAvailability($scope->getScopeId())
        );
    }
}
