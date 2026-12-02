<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Shipments\Actions;

use AIArmada\CommerceSupport\Support\OwnerScopeOverride;
use AIArmada\Shipping\Contracts\StatusMapperInterface;
use AIArmada\Shipping\Data\TrackingEventData;
use AIArmada\Shipping\Data\TrackingStatus;
use AIArmada\Shipping\Features\Shipments\Events\ShipmentDelivered;
use AIArmada\Shipping\Features\Shipments\Events\ShipmentStatusChanged;
use AIArmada\Shipping\Features\Shipments\Events\TrackingUpdated;
use AIArmada\Shipping\Features\Shipments\Models\Shipment;
use AIArmada\Shipping\Features\Shipments\Models\ShipmentEvent;
use AIArmada\Shipping\Features\Shipments\States\AwaitingPickup;
use AIArmada\Shipping\Features\Shipments\States\Delivered;
use AIArmada\Shipping\Features\Shipments\States\ExceptionStatus;
use AIArmada\Shipping\Features\Shipments\States\InTransit;
use AIArmada\Shipping\Features\Shipments\States\OutForDelivery;
use AIArmada\Shipping\Features\Shipments\States\ReturnToSender;
use AIArmada\Shipping\Features\Shipments\States\ShipmentStatus as ShipmentStatusState;
use AIArmada\Shipping\ShippingManager;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use RuntimeException;

final class RecordTrackingEvent
{
    use AsAction;

    public function __construct(
        protected readonly ShippingManager $shippingManager,
        protected readonly ?StatusMapperInterface $statusMapper = null,
    ) {}

    public function handle(Shipment $shipment, TrackingEventData $eventData, ?StatusMapperInterface $mapper = null): ?ShipmentEvent
    {
        return $shipment->getConnection()->transaction(function () use ($shipment, $eventData, $mapper): ?ShipmentEvent {
            $shipment = OwnerScopeOverride::withoutIncludeGlobal(fn (): Shipment => $shipment->newQuery()->lockForUpdate()->whereKey($shipment->getKey())->firstOrFail());

            $exists = $shipment->events()
                ->where('carrier_event_code', $eventData->code)
                ->where('occurred_at', $eventData->timestamp)
                ->exists();

            if ($exists) {
                return null;
            }

            $resolvedMapper = $mapper ?? $this->statusMapper
                ?? $this->shippingManager->getStatusMapper($shipment->carrier_code);

            $normalizedStatus = $eventData->normalizedStatus
                ?? ($resolvedMapper?->map($eventData->code) ?? TrackingStatus::InTransit);

            $event = $shipment->events()->make([
                'carrier_event_code' => $eventData->code,
                'normalized_status' => $normalizedStatus,
                'description' => $eventData->description,
                'location' => $eventData->location,
                'city' => $eventData->city,
                'state' => $eventData->state,
                'country' => $eventData->country,
                'occurred_at' => $eventData->timestamp,
                'raw_data' => $eventData->raw,
            ]);

            if (! $event->save()) {
                throw new RuntimeException('Tracking event creation was cancelled.');
            }

            $latestId = $shipment->events()->latest('occurred_at')->orderByDesc('id')->value('id');

            if ($latestId === $event->getKey()) {
                $this->updateShipmentStatus($shipment, $normalizedStatus, CarbonImmutable::make($event->occurred_at) ?? throw new RuntimeException('Tracking event requires an occurrence timestamp.'));
            }

            event(new TrackingUpdated($shipment, collect([$event])));

            return $event;
        });
    }

    protected function updateShipmentStatus(Shipment $shipment, TrackingStatus $trackingStatus, CarbonImmutable $occurredAt): void
    {
        $statusClass = $this->resolveShipmentStatusClass($trackingStatus);

        if ($statusClass === null) {
            return;
        }

        if ($shipment->status->equals($statusClass) || ! $shipment->status->canTransitionTo($statusClass)) {
            return;
        }

        $oldStatus = $shipment->status;
        $shipment->status->transitionTo($statusClass);
        $shipment->refresh();

        if (! $shipment->status->equals($statusClass)) {
            throw new RuntimeException('Tracking shipment status update was cancelled.');
        }

        if ($shipment->status->equals(Delivered::class)) {
            if (! $shipment->update(['delivered_at' => $occurredAt])) {
                throw new RuntimeException('Shipment delivery timestamp update was cancelled.');
            }

            event(new ShipmentDelivered($shipment));
        }

        event(new ShipmentStatusChanged($shipment, $oldStatus, $shipment->status));
    }

    protected function resolveShipmentStatusClass(TrackingStatus $trackingStatus): ?string
    {
        return match ($trackingStatus->getCategory()) {
            'pre_shipment' => ShipmentStatusState::normalize(AwaitingPickup::class),
            'in_transit' => ShipmentStatusState::normalize(InTransit::class),
            'out_for_delivery' => ShipmentStatusState::normalize(OutForDelivery::class),
            'delivered' => ShipmentStatusState::normalize(Delivered::class),
            'exception' => ShipmentStatusState::normalize(ExceptionStatus::class),
            'return' => ShipmentStatusState::normalize(ReturnToSender::class),
            default => null,
        };
    }
}
