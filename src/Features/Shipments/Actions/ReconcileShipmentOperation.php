<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Shipments\Actions;

use AIArmada\Shipping\Data\CarrierOperationResult;
use AIArmada\Shipping\Enums\ShipmentOperationStatus;
use AIArmada\Shipping\Features\Shipments\Models\ShipmentOperation;
use AIArmada\Shipping\Features\Shipments\Persistence\ShipmentOperationWriter;
use AIArmada\Shipping\ShippingManager;
use Lorisleiva\Actions\Concerns\AsAction;
use Throwable;

final class ReconcileShipmentOperation
{
    use AsAction;

    public function handle(ShipmentOperation $operation): CarrierOperationResult
    {
        if ($operation->status() !== ShipmentOperationStatus::Unknown) {
            return CarrierOperationResult::fromArray($operation->carrier_result ?? []);
        }

        $shipment = $operation->shipment;

        if ($shipment === null) {
            return CarrierOperationResult::failed('Shipment not found', retryable: false);
        }

        $operationType = $operation->getAttribute('operation_type');

        if ($operationType === 'cancel') {
            $trackingNumber = $operation->getAttribute('tracking_number') ?? $shipment->getAttribute('tracking_number');

            if (! is_string($trackingNumber) || $trackingNumber === '') {
                $result = CarrierOperationResult::failed('No tracking number to reconcile', retryable: true);
                app(ShipmentOperationWriter::class)->complete($operation, $result);

                return $result;
            }

            try {
                $result = app(ShippingManager::class)->driver((string) $shipment->carrier_code)->cancelShipment($trackingNumber);
            } catch (Throwable $e) {
                return CarrierOperationResult::unknown($e->getMessage());
            }

            app(ShipmentOperationWriter::class)->complete($operation, $result);

            return $result;
        }

        if ($operationType !== 'create') {
            return CarrierOperationResult::unknown('Carrier confirmation is required to reconcile this operation.');
        }

        $driverData = $shipment->carrier_code;
        $trackingNumber = $operation->getAttribute('tracking_number') ?? $shipment->getAttribute('tracking_number');

        if (! is_string($trackingNumber) || $trackingNumber === '') {
            $result = CarrierOperationResult::failed('No tracking number to reconcile', retryable: true);
            app(ShipmentOperationWriter::class)->complete($operation, $result);

            return $result;
        }

        try {
            $manager = app(ShippingManager::class);
            $driver = $manager->driver((string) $driverData);

            $tracking = $driver->track($trackingNumber);
            $provesCreation = in_array($tracking->status->getCategory(), [
                'pre_shipment',
                'in_transit',
                'out_for_delivery',
                'delivered',
            ], true);

            if ($tracking->trackingNumber === $trackingNumber && $provesCreation) {
                $result = CarrierOperationResult::succeeded($trackingNumber);
                app(ShipmentOperationWriter::class)->complete($operation, $result);

                return $result;
            }

            return CarrierOperationResult::unknown('Tracking status: ' . $tracking->status->value);
        } catch (Throwable $e) {
            return CarrierOperationResult::unknown($e->getMessage());
        }
    }
}
