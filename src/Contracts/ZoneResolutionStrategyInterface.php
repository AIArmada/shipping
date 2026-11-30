<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Contracts;

use AIArmada\Shipping\Data\AddressData;
use AIArmada\Shipping\Data\ZoneCandidateData;

/**
 * Strategy for resolving shipping zones for a given address.
 *
 * Register implementations via ZoneResolutionStrategyRegistry
 * to support multiple zone resolution rules (geo-based, B2B,
 * product-class, etc.).
 */
interface ZoneResolutionStrategyInterface
{
    public function key(): string;

    /**
     * @param  list<ZoneCandidateData>  $candidates
     * @return list<string> Ordered candidate IDs
     */
    public function resolve(AddressData $address, array $candidates): array;
}
