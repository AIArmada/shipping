<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Data;

use DateTimeInterface;

final readonly class TrackingEventData
{
    /** @param array<string, mixed>|null $raw */
    public function __construct(
        public string $code,
        public string $description,
        public DateTimeInterface $timestamp,
        public ?TrackingStatus $normalizedStatus = null,
        public ?string $location = null,
        public ?string $city = null,
        public ?string $state = null,
        public ?string $country = null,
        public ?array $raw = null,
    ) {}

    public function getFormattedLocation(): string
    {
        return implode(', ', array_filter([
            $this->city,
            $this->state,
            $this->country,
        ]));
    }
}
