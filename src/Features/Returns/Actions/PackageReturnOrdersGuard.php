<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Returns\Actions;

use AIArmada\Orders\Contracts\PackageReturnVerifier;
use AIArmada\Orders\Support\AssertsOrderOwnerBoundary;
use DomainException;

final class PackageReturnOrdersGuard
{
    public static function assertAvailable(): void
    {
        if (! interface_exists(PackageReturnVerifier::class) || ! trait_exists(AssertsOrderOwnerBoundary::class)) {
            throw new DomainException('Package returns require the aiarmada/orders package.');
        }
    }
}
