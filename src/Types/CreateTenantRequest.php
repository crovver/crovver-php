<?php

declare(strict_types=1);

namespace Crovver\Types;

class CreateTenantRequest
{
    public function __construct(
        public readonly string $externalTenantId,
        public readonly string $name,
        public readonly string $externalUserId,
        public readonly ?string $ownerEmail = null,
        public readonly ?string $ownerName = null,
        public readonly ?string $slug = null,
        /** @var array<string, mixed>|null */
        public readonly ?array $metadata = null,
        /**
         * Phone number with its country code, e.g. "+14155550123" (spaces, dashes, dots and brackets are fine).
         * Optional, like ownerEmail; a customer may have either, both or neither. Stored only — Crovver sends no SMS.
         */
        public readonly ?string $ownerPhone = null,
    ) {}

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return array_filter([
            'externalTenantId'    => $this->externalTenantId,
            'name'                => $this->name,
            'externalUserId'      => $this->externalUserId,
            'ownerEmail'          => $this->ownerEmail,
            'ownerName'           => $this->ownerName,
            'slug'                => $this->slug,
            'metadata'            => $this->metadata,
            'ownerPhone'          => $this->ownerPhone,
        ], fn($v) => $v !== null);
    }
}
