<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Contracts;

use AIArmada\Shipping\Data\TrackingStatus;

interface StatusMapperInterface
{
    public function map(string $carrierEventCode): TrackingStatus;

    public function getCarrierCode(): string;
}
