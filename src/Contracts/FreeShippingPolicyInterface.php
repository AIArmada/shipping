<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Contracts;

use AIArmada\Shipping\Features\Rates\Api\FreeShippingResult;

/**
 * Strategy for evaluating free shipping eligibility.
 *
 * Register implementations via FreeShippingPolicyRegistry
 * to support multiple free-shipping policies (threshold-based,
 * member-only, product-based, etc.).
 */
interface FreeShippingPolicyInterface
{
    public function key(): string;

    /**
     * @param  int|object  $subtotal  Cart subtotal in minor units, or object with subtotal()/getMinorAmount()
     * @param  array<string, mixed>  $context  Additional context (cart data, customer, etc.)
     */
    public function evaluate(int | object $subtotal, array $context = []): ?FreeShippingResult;
}
