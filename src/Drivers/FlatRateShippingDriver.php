<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Drivers;

use AIArmada\Shipping\Contracts\AddressValidationResult;
use AIArmada\Shipping\Contracts\ShippingDriverInterface;
use AIArmada\Shipping\Data\AddressData;
use AIArmada\Shipping\Data\CarrierOperationResult;
use AIArmada\Shipping\Data\DriverCapability;
use AIArmada\Shipping\Data\LabelData;
use AIArmada\Shipping\Data\RateQuoteData;
use AIArmada\Shipping\Data\ShipmentData;
use AIArmada\Shipping\Data\ShippingMethodData;
use AIArmada\Shipping\Data\TrackingData;
use AIArmada\Shipping\Data\TrackingEventData;
use AIArmada\Shipping\Data\TrackingStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

class FlatRateShippingDriver implements ShippingDriverInterface
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        protected readonly array $config = []
    ) {}

    public function getCarrierCode(): string
    {
        return 'flat_rate';
    }

    public function getCarrierName(): string
    {
        return $this->config['name'] ?? 'Flat Rate Shipping';
    }

    public function supports(DriverCapability $capability): bool
    {
        return match ($capability) {
            DriverCapability::RateQuotes => true,
            default => false,
        };
    }

    public function getAvailableMethods(): array
    {
        $rates = $this->config['rates'] ?? [];

        if (! is_array($rates)) {
            $rates = [];
        }

        $result = [];

        foreach ($rates as $code => $rate) {
            $result[] = new ShippingMethodData(
                code: $code,
                name: $rate['name'] ?? ucfirst($code),
                minDays: $rate['estimated_days'] ?? 3,
                maxDays: ($rate['estimated_days'] ?? 3) + 1,
                trackingAvailable: false,
            );
        }

        return $result;
    }

    public function getRates(
        AddressData $origin,
        AddressData $destination,
        array $packages,
        array $options = []
    ): array {
        $rates = $this->config['rates'] ?? [];

        if (! is_array($rates)) {
            $rates = [];
        }
        $currency = is_string($options['currency'] ?? null) && mb_trim($options['currency']) !== ''
            ? mb_strtoupper(mb_trim($options['currency']))
            : ($this->config['currency'] ?? config('shipping.defaults.currency', 'MYR'));

        $result = [];

        foreach ($rates as $code => $rate) {
            $result[] = new RateQuoteData(
                carrier: 'flat_rate',
                service: $code,
                rate: $rate['rate'] ?? 0,
                currency: $currency,
                estimatedDays: $rate['estimated_days'] ?? 3,
                serviceDescription: $rate['name'] ?? ucfirst($code),
                calculatedLocally: true,
            );
        }

        return $result;
    }

    public function createShipment(ShipmentData $data): CarrierOperationResult
    {
        return CarrierOperationResult::succeeded(trackingNumber: 'FLAT-' . (string) Str::ulid());
    }

    public function cancelShipment(string $trackingNumber): CarrierOperationResult
    {
        return CarrierOperationResult::succeeded();
    }

    public function generateLabel(string $trackingNumber, array $options = []): LabelData
    {
        return new LabelData(
            format: 'none',
            url: null,
            content: null,
        );
    }

    public function track(string $trackingNumber): TrackingData
    {
        return new TrackingData(
            trackingNumber: $trackingNumber,
            status: TrackingStatus::AwaitingPickup,
            events: [
                new TrackingEventData(
                    code: 'FLAT',
                    description: 'Flat rate shipment - tracking not available',
                    timestamp: CarbonImmutable::now(),
                    normalizedStatus: TrackingStatus::AwaitingPickup,
                ),
            ],
            carrier: 'flat_rate',
        );
    }

    public function validateAddress(AddressData $address): AddressValidationResult
    {
        return new AddressValidationResult(valid: true);
    }

    public function servicesDestination(AddressData $destination): bool
    {
        return true;
    }
}
