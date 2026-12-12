<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Returns\Actions;

use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\CommerceSupport\Support\OwnerWriteGuard;
use AIArmada\Shipping\Features\Returns\Api\ApproveReturn;
use AIArmada\Shipping\Features\Returns\Models\ReturnAuthorization;
use AIArmada\Shipping\Features\Returns\States\RmaApproved;
use Carbon\CarbonImmutable;
use RuntimeException;

final class ApproveReturnAuthorization implements ApproveReturn
{
    public function execute(string $authorizationId, ?string $notes = null, ?string $actorId = null): string
    {
        return (new ReturnAuthorization)->getConnection()->transaction(function () use ($authorizationId, $notes, $actorId): string {
            $rma = OwnerScopeConfigFactory::forModelClass(ReturnAuthorization::class)->enabled
                ? OwnerWriteGuard::findOrFailForOwner(ReturnAuthorization::class, $authorizationId, lockForUpdate: true)
                : ReturnAuthorization::query()->lockForUpdate()->findOrFail($authorizationId);
            if (! $rma->isPending()) {
                throw new RuntimeException("Return authorization {$rma->rma_number} is not pending.");
            }

            $resolvedActorId = $actorId ?? (auth()->id() !== null ? (string) auth()->id() : null);

            if ($rma->isPackageReturn()) {
                PackageReturnOrdersGuard::assertAvailable();

                app(PackageReturns::class)->approveItems($rma);
            }

            $transitioned = $rma->status->transitionTo(RmaApproved::class);

            if (! $transitioned instanceof ReturnAuthorization) {
                throw new RuntimeException("Return authorization {$rma->rma_number} could not transition to approved.");
            }

            if (! $transitioned->update([
                'approved_at' => CarbonImmutable::now(),
                'approved_by' => $resolvedActorId,
                'metadata' => array_merge($transitioned->metadata ?? [], [
                    'approval_notes' => $notes,
                ]),
            ])) {
                throw new RuntimeException('Return authorization decision persistence was cancelled.');
            }

            return (string) $transitioned->getKey();
        });
    }
}
