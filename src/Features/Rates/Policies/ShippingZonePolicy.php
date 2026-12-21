<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Rates\Policies;

use AIArmada\CommerceSupport\Policies\AuthorizesModelPermissions;
use AIArmada\CommerceSupport\Support\Filament\OwnerUiScope;
use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\Shipping\Features\Rates\Models\ShippingZone;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Policy for ShippingZone model authorization.
 *
 * Controls access to shipping zone configuration.
 */
class ShippingZonePolicy
{
    use AuthorizesModelPermissions;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any shipping zones.
     */
    public function viewAny(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ShippingZone::class, 'viewAny');
    }

    /**
     * Determine whether the user can view the shipping zone.
     *
     * Allows either a permissioned admin (with owner boundary when enabled) or
     * the tenant owner of the zone.
     */
    public function view(Authenticatable $user, ShippingZone $zone): bool
    {
        if (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return $this->hasModelPermission($user, ShippingZone::class, 'view');
        }

        return OwnerUiScope::canAccessRecord($zone);
    }

    /**
     * Determine whether the user can create shipping zones.
     */
    public function create(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ShippingZone::class, 'create')
            && (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled || OwnerUiScope::canCreate(ShippingZone::class));
    }

    /**
     * Determine whether the user can update the shipping zone.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function update(Authenticatable $user, ShippingZone $zone): bool
    {
        if (! $this->hasModelPermission($user, ShippingZone::class, 'update')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($zone);
        }

        return true;
    }

    /**
     * Determine whether the user can delete the shipping zone.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function delete(Authenticatable $user, ShippingZone $zone): bool
    {
        $hasRates = isset($zone->rates_count)
            ? $zone->rates_count > 0
            : $zone->rates()->exists();

        if ($hasRates) {
            return false;
        }

        if (! $this->hasModelPermission($user, ShippingZone::class, 'delete')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($zone);
        }

        return true;
    }

    /**
     * Determine whether the user can manage rates within the zone.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function manageRates(Authenticatable $user, ShippingZone $zone): bool
    {
        if (! $this->hasModelPermission($user, ShippingZone::class, 'manageRates')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($zone);
        }

        return true;
    }
}
