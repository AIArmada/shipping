<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Returns\Actions;

use AIArmada\Shipping\Features\Returns\Models\ReturnAuthorization;
use AIArmada\Shipping\Features\Returns\States\RmaExpired;

final readonly class ExpireReturnAuthorization
{
    public function execute(ReturnAuthorization $rma): ReturnAuthorization
    {
        if (! $rma->isExpired() || $rma->status instanceof RmaExpired) {
            return $rma;
        }

        $transitioned = $rma->status->transitionTo(RmaExpired::class);

        return $transitioned instanceof ReturnAuthorization ? $transitioned : $rma;
    }
}
