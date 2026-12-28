<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Returns\Actions;

use AIArmada\CommerceSupport\Support\OwnerScopeConfigFactory;
use AIArmada\CommerceSupport\Support\OwnerWriteGuard;
use AIArmada\Shipping\Features\Returns\Api\RejectReturn;
use AIArmada\Shipping\Features\Returns\Models\ReturnAuthorization;
use AIArmada\Shipping\Features\Returns\States\RmaRejected;
use Carbon\CarbonImmutable;
use RuntimeException;

final class RejectReturnAuthorization implements RejectReturn
{
    public function execute(string $authorizationId, string $reason, ?string $actorId = null): string
    {
        $expiredNumber = null;

        $result = (new ReturnAuthorization)->getConnection()->transaction(function () use ($authorizationId, $reason, $actorId, &$expiredNumber): string {
            $rma = OwnerScopeConfigFactory::forModelClass(ReturnAuthorization::class)->enabled
                ? OwnerWriteGuard::findOrFailForOwner(ReturnAuthorization::class, $authorizationId, lockForUpdate: true)
                : ReturnAuthorization::query()->lockForUpdate()->findOrFail($authorizationId);

            if ($rma->isExpired()) {
                $rma->expire();
                $expiredNumber = $rma->rma_number;

                return (string) $rma->getKey();
            }

            if (! $rma->isPending()) {
                throw new RuntimeException("Return authorization {$rma->rma_number} is not pending.");
            }

            $resolvedActorId = $actorId ?? (auth()->id() !== null ? (string) auth()->id() : null);

            $transitioned = $rma->status->transitionTo(RmaRejected::class);

            if (! $transitioned instanceof ReturnAuthorization) {
                throw new RuntimeException("Return authorization {$rma->rma_number} could not transition to rejected.");
            }

            if (! $transitioned->update([
                'rejected_at' => CarbonImmutable::now(),
                'rejected_by' => $resolvedActorId,
                'metadata' => array_merge($transitioned->metadata ?? [], [
                    'rejection_reason' => $reason,
                ]),
            ])) {
                throw new RuntimeException('Return authorization decision persistence was cancelled.');
            }

            return (string) $transitioned->getKey();
        });

        if ($expiredNumber !== null) {
            throw new RuntimeException("Return authorization {$expiredNumber} has expired.");
        }

        return $result;
    }
}
