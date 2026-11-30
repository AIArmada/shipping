<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Rates\Actions;

use AIArmada\Shipping\Data\AddressData;
use AIArmada\Shipping\Data\PackageData;
use AIArmada\Shipping\Data\RateQuoteData;
use AIArmada\Shipping\Features\Rates\Api\CalculateRates;
use AIArmada\Shipping\ShippingManager;
use Throwable;

final class CalculateShippingRate implements CalculateRates
{
    public function __construct(
        private readonly ShippingManager $shippingManager,
    ) {}

    /**
     * @param  list<PackageData>  $packages
     * @param  array<string, mixed>  $options
     * @return list<RateQuoteData>
     */
    public function handle(
        AddressData $origin,
        AddressData $destination,
        array $packages,
        ?string $carrier = null,
        array $options = []
    ): array {
        if ($carrier !== null) {
            $driver = $this->shippingManager->driver($carrier);

            return $driver->getRates($origin, $destination, $packages, $options);
        }

        $rates = [];

        foreach ($this->shippingManager->getAvailableDrivers() as $carrierName) {
            try {
                $driver = $this->shippingManager->driver($carrierName);

                if (! $driver->servicesDestination($destination)) {
                    continue;
                }

                $carrierRates = $driver->getRates($origin, $destination, $packages, $options);
                $rates = [...$rates, ...$carrierRates];
            } catch (Throwable $e) {
                report($e);

                continue;
            }
        }

        return array_values(collect($rates)->sortBy('rate')->all());
    }
}
