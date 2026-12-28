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

/**
 * Manual shipping driver for merchants who handle shipping outside the system.
 */
class ManualShippingDriver implements ShippingDriverInterface
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        protected readonly array $config = []
    ) {}

    public function getCarrierCode(): string
    {
        return 'manual';
    }

    public function getCarrierName(): string
    {
        return $this->config['name'] ?? 'Manual Shipping';
    }

    public function supports(DriverCapability $capability): bool
    {
        return $capability === DriverCapability::Tracking;
    }

    public function getAvailableMethods(): array
    {
        return [
            new ShippingMethodData(
                code: 'standard',
                name: 'Standard Shipping',
                description: 'Manually fulfilled',
                minDays: $this->config['estimated_days'] ?? 3,
                maxDays: ($this->config['estimated_days'] ?? 3) + 2,
                trackingAvailable: true,
            ),
        ];
    }

    public function getRates(
        AddressData $origin,
        AddressData $destination,
        array $packages,
        array $options = []
    ): array {
        $rate = $this->config['default_rate'] ?? 0;

        $threshold = $this->config['free_shipping_threshold'] ?? null;
        $cartTotal = $options['cart_total'] ?? 0;

        if ($threshold !== null && $cartTotal >= $threshold) {
            $rate = 0;
        }

        return [
            new RateQuoteData(
                carrier: 'manual',
                service: 'standard',
                rate: $rate,
                currency: is_string($options['currency'] ?? null) && mb_trim($options['currency']) !== ''
                    ? mb_strtoupper(mb_trim($options['currency']))
                    : ($this->config['currency'] ?? config('shipping.defaults.currency', 'MYR')),
                estimatedDays: $this->config['estimated_days'] ?? 3,
                serviceDescription: 'Manual fulfillment',
                calculatedLocally: true,
            ),
        ];
    }

    public function createShipment(ShipmentData $data): CarrierOperationResult
    {
        return CarrierOperationResult::succeeded(trackingNumber: 'MAN-' . (string) Str::ulid());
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
                    code: 'MANUAL',
                    description: 'Manual shipment - tracking not available',
                    timestamp: CarbonImmutable::now(),
                    normalizedStatus: TrackingStatus::AwaitingPickup,
                ),
            ],
            carrier: 'manual',
        );
    }

    public function validateAddress(AddressData $address): AddressValidationResult
    {
        return new AddressValidationResult(
            valid: true,
            warnings: ['Address validation not available for manual shipping.'],
        );
    }

    public function servicesDestination(AddressData $destination): bool
    {
        return true;
    }
}
