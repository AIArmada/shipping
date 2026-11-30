<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Shipments\Actions;

use AIArmada\Shipping\Features\Shipments\Models\Shipment;
use AIArmada\Shipping\Features\Shipments\Models\ShipmentLabel;
use AIArmada\Shipping\ShippingManager;
use Carbon\CarbonImmutable;
use Lorisleiva\Actions\Concerns\AsAction;
use RuntimeException;

final class GenerateLabel
{
    use AsAction;

    public function __construct(
        protected readonly ShippingManager $shippingManager,
    ) {}

    /** @param array<string, mixed> $options */
    public function handle(Shipment $shipment, array $options = []): ShipmentLabel
    {
        if ($shipment->tracking_number === null) {
            throw new RuntimeException('Cannot generate label for shipment without tracking number');
        }

        $driver = $this->shippingManager->driver($shipment->carrier_code);

        $labelData = $driver->generateLabel($shipment->tracking_number, $options);

        $label = $shipment->labels()->create([
            'format' => $labelData->format,
            'size' => $labelData->size,
            'url' => $labelData->url,
            'content' => $labelData->content,
            'generated_at' => CarbonImmutable::now(),
        ]);

        return $label;
    }
}
