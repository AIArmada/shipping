<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Rates\EntryPoints\Cart;

use AIArmada\Cart\Cart;
use AIArmada\Cart\Conditions\CartCondition;
use AIArmada\Cart\Runtime\ConditionProviderInterface;
use AIArmada\Cart\Support\CartMoney;
use AIArmada\Shipping\Data\AddressData;
use AIArmada\Shipping\Data\PackageData;
use AIArmada\Shipping\Data\RateQuoteData;
use AIArmada\Shipping\Features\Rates\Api\EvaluateFreeShipping;
use AIArmada\Shipping\Features\Rates\Api\ShopRates;
use AIArmada\Shipping\Support\ComponentLines;

class ShippingConditionProvider implements ConditionProviderInterface
{
    private const string CONDITION_TYPE = 'shipping';

    private const int CONDITION_PRIORITY = 80;

    private const string SHIPPING_ADDRESS_KEY = 'shipping_address';

    private const string SELECTED_METHOD_KEY = 'selected_shipping_method';

    public function __construct(
        protected readonly ShopRates $rateEngine,
        protected readonly ?EvaluateFreeShipping $freeShippingEvaluator = null
    ) {}

    /**
     * @return array<CartCondition>
     */
    public function getConditionsFor(Cart $cart): array
    {
        $destination = $this->getShippingAddress($cart);

        if ($destination === null) {
            return [];
        }

        $rate = $this->getSelectedRate($cart, $destination);

        if ($rate === null) {
            return [];
        }

        if ($this->freeShippingEvaluator !== null) {
            $freeResult = $this->freeShippingEvaluator->evaluate($cart);
            if ($freeResult !== null && $freeResult->applies) {
                $rate = $rate->withRate(0)->withNote('Free shipping applied');
            }
        }

        $condition = new ShippingCondition(
            name: $rate->service,
            type: self::CONDITION_TYPE,
            value: $rate->rate,
            attributes: [
                'currency' => $rate->currency,
                'carrier' => $rate->carrier,
                'service' => $rate->service,
                'estimated_days' => $rate->estimatedDays,
                'quote_id' => $rate->quoteId,
                'note' => $rate->note,
                'order' => self::CONDITION_PRIORITY,
            ],
        );

        return [$condition->asCartCondition()];
    }

    public function validate(CartCondition $condition, Cart $cart): bool
    {
        if ($condition->getType() !== self::CONDITION_TYPE) {
            return true;
        }

        return $this->getShippingAddress($cart) !== null && $this->cartToPackages($cart) !== [];
    }

    public function getType(): string
    {
        return self::CONDITION_TYPE;
    }

    public function getPriority(): int
    {
        return self::CONDITION_PRIORITY;
    }

    protected function getSelectedRate(Cart $cart, AddressData $destination): ?RateQuoteData
    {
        $selectedMethod = $cart->getMetadata(self::SELECTED_METHOD_KEY);

        if (! is_array($selectedMethod) || ! is_string($selectedMethod['carrier'] ?? null) || ! is_string($selectedMethod['service'] ?? null)) {
            $selectedMethod = null;
        }

        $origin = $this->getOriginAddress();
        $packages = $this->cartToPackages($cart);
        if ($packages === []) {
            return null;
        }

        $options = ['cart_total' => 0, 'item_count' => 0, 'currency' => CartMoney::currency()];

        foreach ($cart->getItems() as $item) {
            if ($item->getAttribute('requires_shipping') === false) {
                continue;
            }

            $options['cart_total'] += $item->getRawSubtotal();
            $quantity = max(1, (int) $item->quantity);
            $components = ComponentLines::fromCartItem($item);

            if ($components !== []) {
                foreach (ComponentLines::expand($components, $quantity) as $component) {
                    if ($component['requires_shipping']) {
                        $options['item_count'] += max(0, (int) $component['quantity']);
                    }
                }

                continue;
            }

            $options['item_count'] += $quantity;
        }

        if ($selectedMethod !== null) {
            $allRates = $this->rateEngine->getAllRates($origin, $destination, $packages, $options);

            foreach ($allRates as $rate) {
                if ($rate->carrier === $selectedMethod['carrier'] && $rate->service === $selectedMethod['service']) {
                    return $rate;
                }
            }

            return null;
        }

        return $this->rateEngine->getBestRate($origin, $destination, $packages, $options);
    }

    protected function getShippingAddress(Cart $cart): ?AddressData
    {
        $addressData = $cart->getMetadata(self::SHIPPING_ADDRESS_KEY);

        if (! is_array($addressData)) {
            return null;
        }

        $name = $addressData['name'] ?? null;
        $phone = $addressData['phone'] ?? null;
        $line1 = $addressData['line1'] ?? null;
        $postcode = $addressData['postcode'] ?? $addressData['postCode'] ?? null;

        if (! is_string($name) || mb_trim($name) === '') {
            return null;
        }

        if (! is_string($phone) || mb_trim($phone) === '') {
            return null;
        }

        if (! is_string($line1) || mb_trim($line1) === '') {
            return null;
        }

        if (! is_string($postcode) || mb_trim($postcode) === '') {
            return null;
        }

        $country = $addressData['country'] ?? $addressData['countryCode'] ?? $addressData['country_code'] ?? 'MY';
        if (! is_string($country) || mb_trim($country) === '') {
            $country = 'MY';
        }

        $isResidential = $addressData['isResidential'] ?? $addressData['is_residential'] ?? true;
        if (! is_bool($isResidential)) {
            $isResidential = true;
        }

        return AddressData::from([
            'name' => $name,
            'phone' => $phone,
            'line1' => $line1,
            'postcode' => $postcode,
            'country' => $country,
            'company' => $addressData['company'] ?? null,
            'email' => $addressData['email'] ?? null,
            'line2' => $addressData['line2'] ?? null,
            'city' => $addressData['city'] ?? null,
            'state' => $addressData['state'] ?? null,
            'latitude' => $addressData['latitude'] ?? null,
            'longitude' => $addressData['longitude'] ?? null,
            'isResidential' => $isResidential,
        ]);
    }

    protected function getOriginAddress(): AddressData
    {
        $origin = config('shipping.defaults.origin', []);

        return new AddressData(
            name: $origin['name'] ?? config('app.name', 'Store'),
            phone: $origin['phone'] ?? '',
            line1: $origin['line1'] ?? $origin['address'] ?? '',
            postcode: $origin['postcode'] ?? '',
            country: $origin['country'] ?? $origin['country_code'] ?? 'MY',
            state: $origin['state'] ?? null,
            city: $origin['city'] ?? null,
        );
    }

    /**
     * @return array<PackageData>
     */
    protected function cartToPackages(Cart $cart): array
    {
        $packages = [];
        $totalValue = 0;
        $requiresShipping = false;

        foreach ($cart->getItems() as $item) {
            $quantity = max(1, (int) $item->quantity);
            $components = ComponentLines::fromCartItem($item);

            if ($components !== []) {
                $declaredValue = $item->getRawSubtotal();
                $allocatedDeclaredValue = false;
                $hasPhysicalComponent = false;

                foreach (ComponentLines::expand($components, $quantity) as $component) {
                    if (! $component['requires_shipping']) {
                        continue;
                    }

                    $requiresShipping = true;

                    if (! $hasPhysicalComponent) {
                        $totalValue += $declaredValue;
                        $hasPhysicalComponent = true;
                    }

                    if ($component['weight'] === null) {
                        continue;
                    }

                    $weight = (int) $component['weight'] * (int) $component['quantity'];

                    if ($weight <= 0) {
                        continue;
                    }

                    $packages[] = new PackageData(
                        weight: $weight,
                        length: $component['dimensions']['length'] ?? null,
                        width: $component['dimensions']['width'] ?? null,
                        height: $component['dimensions']['height'] ?? null,
                        declaredValue: $allocatedDeclaredValue ? null : $declaredValue,
                    );

                    $allocatedDeclaredValue = true;
                }

                continue;
            }

            if ($item->getAttribute('requires_shipping') === false) {
                continue;
            }

            $requiresShipping = true;
            $totalValue += $item->getRawSubtotal();

            $attributes = [
                'weight_grams' => $item->getAttribute('weight_grams'),
                'weight' => $item->getAttribute('weight'),
            ];

            $weight = ComponentLines::grams([
                $attributes['weight_grams'],
                $attributes['weight'],
            ]);

            if ($weight === null) {
                continue;
            }

            $dimensions = ComponentLines::dimensions([
                $item->getAttribute('dimensions'),
            ], [
                'length_cm' => $item->getAttribute('length_cm'),
                'width_cm' => $item->getAttribute('width_cm'),
                'height_cm' => $item->getAttribute('height_cm'),
            ]);

            $packages[] = new PackageData(
                weight: $weight * $quantity,
                length: $dimensions['length'] ?? null,
                width: $dimensions['width'] ?? null,
                height: $dimensions['height'] ?? null,
                declaredValue: $item->getRawSubtotal(),
            );
        }

        if ($packages === [] && $requiresShipping) {
            return [new PackageData(weight: 0, declaredValue: $totalValue)];
        }

        return $packages;
    }
}
