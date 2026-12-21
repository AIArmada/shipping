<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Shipments\Policies;

use AIArmada\CommerceSupport\Policies\AuthorizesModelPermissions;
use AIArmada\CommerceSupport\Support\Filament\OwnerUiScope;
use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\Shipping\Features\Shipments\Models\Shipment;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Policy for Shipment model authorization.
 *
 * Provides granular access control for shipment operations.
 */
class ShipmentPolicy
{
    use AuthorizesModelPermissions;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any shipments.
     */
    public function viewAny(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, Shipment::class, 'viewAny');
    }

    /**
     * Determine whether the user can view the shipment.
     *
     * Allows either a permissioned admin (with owner boundary when enabled) or
     * the tenant owner of the shipment (customer self-service without admin permission).
     */
    public function view(Authenticatable $user, Shipment $shipment): bool
    {
        if (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return $this->hasModelPermission($user, Shipment::class, 'view');
        }

        return OwnerUiScope::canAccessRecord($shipment);
    }

    /**
     * Determine whether the user can create shipments.
     */
    public function create(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, Shipment::class, 'create')
            && (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled || OwnerUiScope::canCreate(Shipment::class));
    }

    /**
     * Determine whether the user can update the shipment.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function update(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->isTerminal()) {
            return false;
        }

        if (! $this->hasModelPermission($user, Shipment::class, 'update')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($shipment);
        }

        return true;
    }

    /**
     * Determine whether the user can delete the shipment.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function delete(Authenticatable $user, Shipment $shipment): bool
    {
        if (! $shipment->isCancellable()) {
            return false;
        }

        if (! $this->hasModelPermission($user, Shipment::class, 'delete')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($shipment);
        }

        return true;
    }

    /**
     * Determine whether the user can ship the shipment.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function ship(Authenticatable $user, Shipment $shipment): bool
    {
        if (! $shipment->isPending()) {
            return false;
        }

        if (! $this->hasModelPermission($user, Shipment::class, 'ship')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($shipment);
        }

        return true;
    }

    /**
     * Determine whether the user can cancel the shipment.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function cancel(Authenticatable $user, Shipment $shipment): bool
    {
        if (! $shipment->isCancellable()) {
            return false;
        }

        if (! $this->hasModelPermission($user, Shipment::class, 'cancel')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($shipment);
        }

        return true;
    }

    /**
     * Determine whether the user can print labels.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function printLabel(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->tracking_number === null) {
            return false;
        }

        if (! $this->hasModelPermission($user, Shipment::class, 'printLabel')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($shipment);
        }

        return true;
    }

    /**
     * Determine whether the user can sync tracking.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function syncTracking(Authenticatable $user, Shipment $shipment): bool
    {
        if ($shipment->tracking_number === null) {
            return false;
        }

        if (! $this->hasModelPermission($user, Shipment::class, 'syncTracking')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($shipment);
        }

        return true;
    }
}
