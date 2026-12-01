<?php

declare(strict_types=1);

namespace Crovver\Types;

class CreateTenantRequest
{
    /**
     * @param ?string $externalTenantId The workspace ID (B2B). Pass null for an individual customer (D2C):
     *                                  the tenant is keyed on $externalUserId and the field is not sent.
     * @param ?string $ownerEmail       Also becomes the customer's email in the dashboard when it has none.
     */
    public function __construct(
        public readonly ?string $externalTenantId,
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
        /** Free text shown on the customer's page in the Crovver dashboard (up to 2000 characters). Optional. */
        public readonly ?string $description = null,
        /** The customer's country, ISO 3166-1 alpha-2, e.g. "US". Optional. */
        public readonly ?string $countryCode = null,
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
            'description'         => $this->description,
            'countryCode'         => $this->countryCode,
        ], fn($v) => $v !== null);
    }
}
