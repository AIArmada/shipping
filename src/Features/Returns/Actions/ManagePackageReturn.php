<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Returns\Actions;

use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\CommerceSupport\Support\OwnerWriteGuard;
use AIArmada\Shipping\Features\Returns\Api\PackageReturnWorkflow;
use AIArmada\Shipping\Features\Returns\Models\ReturnAuthorization;

final readonly class ManagePackageReturn implements PackageReturnWorkflow
{
    /** @return array<string, string> */
    public function shippedUnits(string $shipmentId): array
    {
        return $this->returns()->shippedUnits($shipmentId);
    }

    public function request(string $shipmentId, string $orderItemId, int $ordinal, string $reason): string
    {
        return (string) $this->returns()->request($shipmentId, $orderItemId, $ordinal, $reason)->getKey();
    }

    public function receive(string $authorizationId, array $inspection, ?string $locationId = null): string
    {
        $rma = $this->authorization($authorizationId);

        return (string) $this->returns()->receive($rma, $inspection, $locationId)->getKey();
    }

    public function complete(string $authorizationId, ?string $transactionId = null): string
    {
        $rma = $this->authorization($authorizationId);

        return (string) $this->returns()->complete($rma, $transactionId)->getKey();
    }

    private function returns(): PackageReturns
    {
        PackageReturnOrdersGuard::assertAvailable();

        return app(PackageReturns::class);
    }

    private function authorization(string $id): ReturnAuthorization
    {
        return OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled
            ? OwnerWriteGuard::findOrFailForOwner(ReturnAuthorization::class, $id)
            : ReturnAuthorization::query()->findOrFail($id);
    }
}
