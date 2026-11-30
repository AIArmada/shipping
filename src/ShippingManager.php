<?php

declare(strict_types=1);

namespace AIArmada\Shipping;

use AIArmada\Shipping\Contracts\ShippingDriverInterface;
use AIArmada\Shipping\Contracts\StatusMapperInterface;
use AIArmada\Shipping\Data\AddressData;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class ShippingManager
{
    protected Container $container;

    /**
     * @var array<string, Closure>
     */
    protected array $customCreators = [];

    /**
     * @var array<string, StatusMapperInterface>
     */
    protected array $statusMappers = [];

    /**
     * Driver instances resolved during the current application scope.
     *
     * The manager is request-scoped by the service provider, so this cache is
     * safe for Octane and avoids rebuilding drivers within one request.
     *
     * @var array<string, ShippingDriverInterface>
     */
    protected array $drivers = [];

    /**
     * Request-scoped default driver override.
     */
    protected ?string $defaultDriverOverride = null;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    /**
     * @param  array<mixed>  $parameters
     */
    public function __call(string $method, array $parameters): mixed
    {
        return $this->driver()->{$method}(...$parameters);
    }

    public function driver(?string $driver = null): ShippingDriverInterface
    {
        $driver ??= $this->getDefaultDriver();

        if (! isset($this->drivers[$driver])) {
            $this->drivers[$driver] = $this->createDriver($driver);
        }

        return $this->drivers[$driver];
    }

    public function getDefaultDriver(): string
    {
        return $this->defaultDriverOverride
            ?? $this->container->get('config')->get('shipping.drivers.default', 'manual');
    }

    public function setDefaultDriver(string $name): void
    {
        $this->defaultDriverOverride = $name;
    }

    public function extend(string $driver, Closure $callback): self
    {
        $this->customCreators[$driver] = $callback;

        return $this;
    }

    public function registerStatusMapper(StatusMapperInterface $mapper): self
    {
        $this->statusMappers[$mapper->getCarrierCode()] = $mapper;

        return $this;
    }

    public function getStatusMapper(string $carrierCode): ?StatusMapperInterface
    {
        return $this->statusMappers[$carrierCode] ?? null;
    }

    /**
     * @return array<string>
     */
    public function getAvailableDrivers(): array
    {
        $configuredDrivers = array_keys(
            $this->container->get('config')->get('shipping.drivers', [])
        );
        $configuredDrivers = array_values(array_filter(
            $configuredDrivers,
            static fn (int | string $driver): bool => is_string($driver) && $driver !== 'default',
        ));

        $customDrivers = array_keys($this->customCreators);

        return array_values(array_unique(array_merge($configuredDrivers, $customDrivers)));
    }

    /**
     * @return Collection<int, ShippingDriverInterface>
     */
    public function getDriversForDestination(AddressData $destination): Collection
    {
        $drivers = collect();

        foreach ($this->getAvailableDrivers() as $name) {
            $driver = $this->driver($name);

            if ($driver->servicesDestination($destination)) {
                $drivers->push($driver);
            }
        }

        return $drivers;
    }

    public function hasDriver(string $driver): bool
    {
        return isset($this->customCreators[$driver])
            || $this->container->get('config')->has("shipping.drivers.{$driver}");
    }

    protected function createDriver(string $driver): ShippingDriverInterface
    {
        if (isset($this->customCreators[$driver])) {
            return $this->callCustomCreator($driver);
        }

        $binding = 'shipping.driver.' . $driver;

        if ($this->container->bound($binding)) {
            return $this->container->make($binding);
        }

        throw new InvalidArgumentException("Driver [{$driver}] not supported.");
    }

    protected function callCustomCreator(string $driver): ShippingDriverInterface
    {
        return $this->customCreators[$driver]($this->container);
    }
}
