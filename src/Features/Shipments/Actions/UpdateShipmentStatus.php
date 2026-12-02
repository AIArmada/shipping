<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Shipments\Actions;

use AIArmada\CommerceSupport\Support\OwnerScopeOverride;
use AIArmada\Shipping\Features\Shipments\Exceptions\InvalidStatusTransitionException;
use AIArmada\Shipping\Features\Shipments\Models\Shipment;
use AIArmada\Shipping\Features\Shipments\States\Delivered;
use AIArmada\Shipping\Features\Shipments\States\ShipmentStatus as ShipmentStatusState;
use AIArmada\Shipping\Features\Shipments\States\Shipped;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use RuntimeException;

final class UpdateShipmentStatus
{
    use AsAction;

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function handle(
        Shipment $shipment,
        ShipmentStatusState | string $status,
        ?string $description = null,
        ?string $location = null,
        array $metadata = []
    ): Shipment {
        return $shipment->getConnection()->transaction(function () use ($shipment, $status, $description, $location, $metadata): Shipment {
            $shipment = OwnerScopeOverride::withoutIncludeGlobal(fn (): Shipment => $shipment->newQuery()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail());
            $previousStatus = $shipment->status;

            $nextStatusClass = ShipmentStatusState::resolveStateClassFor($status, $shipment);
            $nextStatus = new $nextStatusClass($shipment);

            if (! $previousStatus->canTransitionTo($nextStatusClass)) {
                throw new InvalidStatusTransitionException($previousStatus, $nextStatus);
            }

            $shipment->forceFill([
                'status' => $nextStatus,
            ]);

            if ($shipment->status instanceof Shipped && $shipment->shipped_at === null) {
                $shipment->shipped_at = CarbonImmutable::now();
            }

            if ($shipment->status instanceof Delivered && $shipment->delivered_at === null) {
                $shipment->delivered_at = CarbonImmutable::now();
            }

            if (! $shipment->save()) {
                throw new RuntimeException('Shipment status update was cancelled.');
            }

            $event = $shipment->events()->make([
                'carrier_event_code' => 'internal:' . $nextStatus->getValue(),
                'normalized_status' => $nextStatus->toTrackingStatus(),
                'description' => $description,
                'location' => $location,
                'raw_data' => $metadata ?: null,
                'occurred_at' => CarbonImmutable::now(),
            ]);

            if (! $event->save()) {
                throw new RuntimeException('Shipment status event creation was cancelled.');
            }

            return $shipment;
        });
    }
}
