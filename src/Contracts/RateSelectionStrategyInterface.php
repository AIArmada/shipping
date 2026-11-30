<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Contracts;

use AIArmada\Shipping\Data\RateQuoteData;

interface RateSelectionStrategyInterface
{
    /**
     * @param  list<RateQuoteData>  $rates
     * @param  array<string, mixed>  $options
     */
    public function select(array $rates, array $options = []): ?RateQuoteData;

    public function getStrategyName(): string;
}
