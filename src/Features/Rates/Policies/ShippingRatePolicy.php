<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Rates\Policies;

use AIArmada\CommerceSupport\Policies\AuthorizesModelPermissions;
use AIArmada\CommerceSupport\Support\Filament\OwnerUiScope;
use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\Shipping\Features\Rates\Models\ShippingRate;
use AIArmada\Shipping\Features\Rates\Models\ShippingZone;
use Illuminate\Contracts\Auth\Authenticatable;

final class ShippingRatePolicy
{
    use AuthorizesModelPermissions;

    public function viewAny(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ShippingRate::class, 'viewAny');
    }

    public function view(Authenticatable $user, ShippingRate $rate): bool
    {
        /** @var ShippingZone|null $zone */
        $zone = $rate->zone;

        return $zone instanceof ShippingZone
            && $this->hasModelPermission($user, ShippingRate::class, 'view')
            && OwnerUiScope::canAccessRecord($zone);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ShippingRate::class, 'create')
            && (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled || OwnerUiScope::canCreate(ShippingZone::class));
    }

    public function update(Authenticatable $user, ShippingRate $rate): bool
    {
        /** @var ShippingZone|null $zone */
        $zone = $rate->zone;

        return $zone instanceof ShippingZone
            && $this->hasModelPermission($user, ShippingRate::class, 'update')
            && OwnerUiScope::canMutateRecord($zone);
    }

    public function delete(Authenticatable $user, ShippingRate $rate): bool
    {
        /** @var ShippingZone|null $zone */
        $zone = $rate->zone;

        return $zone instanceof ShippingZone
            && $this->hasModelPermission($user, ShippingRate::class, 'delete')
            && OwnerUiScope::canMutateRecord($zone);
    }

    public function deleteAny(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ShippingRate::class, 'delete')
            && (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled || OwnerUiScope::canCreate(ShippingZone::class));
    }
}
