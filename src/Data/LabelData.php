<?php

declare(strict_types=1);

namespace AIArmada\Shipping\Data;

final readonly class LabelData
{
    public function __construct(
        public string $format,
        public ?string $url = null,
        public ?string $content = null,
        public ?string $size = null,
        public ?string $trackingNumber = null,
    ) {}

    public function hasUrl(): bool
    {
        return $this->url !== null;
    }

    public function hasContent(): bool
    {
        return $this->content !== null;
    }

    public function getDecodedContent(): ?string
    {
        if ($this->content === null) {
            return null;
        }

        $decoded = base64_decode($this->content, true);

        return $decoded === false ? null : $decoded;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
