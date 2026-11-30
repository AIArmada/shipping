<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Contracts;

use AIArmada\Shipping\Data\AddressData;
use AIArmada\Shipping\Data\CarrierOperationResult;
use AIArmada\Shipping\Data\DriverCapability;
use AIArmada\Shipping\Data\LabelData;
use AIArmada\Shipping\Data\PackageData;
use AIArmada\Shipping\Data\RateQuoteData;
use AIArmada\Shipping\Data\ShipmentData;
use AIArmada\Shipping\Data\ShippingMethodData;
use AIArmada\Shipping\Data\TrackingData;

interface ShippingDriverInterface
{
    public function getCarrierCode(): string;

    public function getCarrierName(): string;

    public function supports(DriverCapability $capability): bool;

    /**
     * @return list<ShippingMethodData>
     */
    public function getAvailableMethods(): array;

    /**
     * @param  array<PackageData>  $packages
     * @param  array<string, mixed>  $options
     * @return list<RateQuoteData>
     */
    public function getRates(
        AddressData $origin,
        AddressData $destination,
        array $packages,
        array $options = []
    ): array;

    public function createShipment(ShipmentData $data): CarrierOperationResult;

    public function cancelShipment(string $trackingNumber): CarrierOperationResult;

    /**
     * @param  array<string, mixed>  $options
     */
    public function generateLabel(string $trackingNumber, array $options = []): LabelData;

    public function track(string $trackingNumber): TrackingData;

    public function validateAddress(AddressData $address): AddressValidationResult;

    public function servicesDestination(AddressData $destination): bool;
}
