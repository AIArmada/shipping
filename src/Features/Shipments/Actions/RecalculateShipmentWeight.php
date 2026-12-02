<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Shipments\Actions;

use AIArmada\CommerceSupport\Support\OwnerScopeOverride;
use AIArmada\Shipping\Features\Shipments\Models\Shipment;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use RuntimeException;

final class RecalculateShipmentWeight
{
    use AsAction;

    public function handle(Shipment $shipment): Shipment
    {
        return $shipment->getConnection()->transaction(function () use ($shipment): Shipment {
            $locked = OwnerScopeOverride::withoutIncludeGlobal(fn (): Shipment => $shipment->newQuery()->whereKey($shipment->getKey())->lockForUpdate()->firstOrFail());
            $parcels = $locked->metadata['packages'] ?? [];
            $totalWeight = $parcels === []
                ? (int) $locked->items()->sum(DB::raw('weight * quantity'))
                : array_sum(array_map(fn (array $parcel): int => $parcel['weight'] * $parcel['quantity'], $parcels));

            if (! $locked->update(['total_weight' => $totalWeight])) {
                throw new RuntimeException('Shipment weight update was cancelled.');
            }

            return $locked;
        });
    }
}
