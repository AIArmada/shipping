<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Features\Reporting;

use AIArmada\Shipping\Features\Reporting\Api\DashboardStats;
use AIArmada\Shipping\Features\Reporting\Queries\ShippingStatsAggregator;
use Illuminate\Support\ServiceProvider;

final class FeatureServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $app = $this->app;

        $app->bind(DashboardStats::class, ShippingStatsAggregator::class);
    }
}
