<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Returns\Policies;

use AIArmada\CommerceSupport\Policies\AuthorizesModelPermissions;
use AIArmada\CommerceSupport\Support\Filament\OwnerUiScope;
use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\Shipping\Features\Returns\Models\ReturnAuthorization;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Policy for ReturnAuthorization model authorization.
 *
 * Controls access to return merchandise authorization operations.
 */
class ReturnAuthorizationPolicy
{
    use AuthorizesModelPermissions;
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any return authorizations.
     */
    public function viewAny(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ReturnAuthorization::class, 'viewAny');
    }

    /**
     * Determine whether the user can view the return authorization.
     *
     * Allows either a permissioned admin (with owner boundary when enabled)
     * or the tenant owner of the RMA (customer self-service).
     */
    public function view(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return $this->hasModelPermission($user, ReturnAuthorization::class, 'view');
        }

        return OwnerUiScope::canAccessRecord($rma);
    }

    /**
     * Determine whether the user can create return authorizations.
     */
    public function create(Authenticatable $user): bool
    {
        return $this->hasModelPermission($user, ReturnAuthorization::class, 'create')
            && (! OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled || OwnerUiScope::canCreate(ReturnAuthorization::class));
    }

    /**
     * Determine whether the user can update the return authorization.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function update(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if ($rma->isCompleted() || $rma->isCancelled()) {
            return false;
        }

        if ($rma->isPackageReturn()) {
            return false;
        }

        if (! $this->hasModelPermission($user, ReturnAuthorization::class, 'update')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($rma);
        }

        return true;
    }

    /**
     * Determine whether the user can delete the return authorization.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function delete(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if (! $rma->isPending()) {
            return false;
        }

        if (! $this->hasModelPermission($user, ReturnAuthorization::class, 'delete')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($rma);
        }

        return true;
    }

    /**
     * Determine whether the user can approve the return authorization.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function approve(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if (! $rma->isPending()) {
            return false;
        }

        if (! $this->hasModelPermission($user, ReturnAuthorization::class, 'approve')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($rma);
        }

        return true;
    }

    /**
     * Determine whether the user can reject the return authorization.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function reject(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if (! $rma->isPending()) {
            return false;
        }

        if (! $this->hasModelPermission($user, ReturnAuthorization::class, 'reject')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($rma);
        }

        return true;
    }

    /**
     * Determine whether the user can receive items for the return.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function receive(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if (! $rma->isApproved()) {
            return false;
        }

        if (! $this->hasModelPermission($user, ReturnAuthorization::class, 'receive')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($rma);
        }

        return true;
    }

    /**
     * Determine whether the user can complete the return process.
     *
     * When owner mode is enabled, permission is necessary but not sufficient — the
     * owner boundary must also pass to prevent cross-tenant IDOR.
     */
    public function complete(Authenticatable $user, ReturnAuthorization $rma): bool
    {
        if (! $rma->isReceived()) {
            return false;
        }

        if (! $this->hasModelPermission($user, ReturnAuthorization::class, 'complete')) {
            return false;
        }

        if (OwnerScopeConfigFactory::fromConfig('shipping.owner')->enabled) {
            return OwnerUiScope::canMutateRecord($rma);
        }

        return true;
    }
}
