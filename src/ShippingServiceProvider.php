<?php

declare(strict_types=1);

namespace AIArmada\Shipping;

use AIArmada\CommerceSupport\Authorization\PermissionCatalog;
use AIArmada\Orders\Contracts\FulfillmentHandler;
use AIArmada\Orders\Contracts\PackageReturnVerifier;
use AIArmada\Orders\Contracts\PackageShipmentVerifier;
use AIArmada\Shipping\Contracts\ZoneRateReader;
use AIArmada\Shipping\Drivers\FlatRateShippingDriver;
use AIArmada\Shipping\Drivers\ManualShippingDriver;
use AIArmada\Shipping\Drivers\NullShippingDriver;
use AIArmada\Shipping\Drivers\ZoneBasedShippingDriver;
use AIArmada\Shipping\Features\Returns\Actions\PackageReturns;
use AIArmada\Shipping\Features\Shipments\Actions\OrderFulfillmentHandler;
use AIArmada\Shipping\Features\Shipments\Actions\ShipmentService;
use AIArmada\Shipping\Features\Shipments\Queries\PackageShipmentVerification;
use Illuminate\Contracts\Foundation\Application;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class ShippingServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('shipping')
            ->hasConfigFile()
            ->runsMigrations()
            ->discoversMigrations();
    }

    public function packageRegistered(): void
    {
        $this->app->register(Features\Rates\FeatureServiceProvider::class);
        $this->app->register(Features\Reporting\FeatureServiceProvider::class);
        $this->app->register(Features\Returns\FeatureServiceProvider::class);
        $this->app->register(Features\Shipments\FeatureServiceProvider::class);

        $this->app->scoped(ShippingManager::class, function ($app): ShippingManager {
            return new ShippingManager($app);
        });

        $this->app->alias(ShippingManager::class, 'shipping');

        $this->app->bind('shipping.driver.null', fn (): NullShippingDriver => new NullShippingDriver);
        $this->app->bind('shipping.driver.manual', fn (Application $app): ManualShippingDriver => new ManualShippingDriver((array) $app->make('config')->get('shipping.drivers.manual', [])));
        $this->app->bind('shipping.driver.flat_rate', fn (Application $app): FlatRateShippingDriver => new FlatRateShippingDriver((array) $app->make('config')->get('shipping.drivers.flat_rate', [])));
        $this->app->bind('shipping.driver.zone', fn (Application $app): ZoneBasedShippingDriver => new ZoneBasedShippingDriver($app->make(ZoneRateReader::class), (array) $app->make('config')->get('shipping.drivers.zone', [])));

        $this->registerOrdersIntegration();
    }

    protected function registerOrdersIntegration(): void
    {
        if (! interface_exists(FulfillmentHandler::class)) {
            return;
        }

        $this->app->bind(PackageReturnVerifier::class, PackageReturns::class);
        $this->app->bind(PackageShipmentVerifier::class, PackageShipmentVerification::class);

        $this->app->bind(
            FulfillmentHandler::class,
            function ($app): OrderFulfillmentHandler {
                return new OrderFulfillmentHandler(
                    $app->make(ShippingManager::class),
                    $app->make(ShipmentService::class),
                );
            }
        );
    }

    public function packageBooted(): void
    {
        if ($this->app->bound(PermissionCatalog::class)) {
            $catalog = $this->app->make(PermissionCatalog::class);
            $catalog->registerModelActions(Features\Shipments\Models\Shipment::class, ['ship', 'cancel', 'printLabel', 'syncTracking']);
            $catalog->registerModelActions(Features\Rates\Models\ShippingZone::class, ['manageRates']);
            $catalog->registerModelActions(Features\Returns\Models\ReturnAuthorization::class, ['approve', 'reject', 'receive', 'complete']);
        }
    }

    public function bootingPackage(): void
    {
        $this->loadRoutesFrom(__DIR__ . '/Features/Shipments/EntryPoints/Routes/web.php');

    }
}
