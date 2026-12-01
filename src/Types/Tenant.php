<?php

declare(strict_types=1);

namespace Crovver\Types;

class Tenant
{
    public function __construct(
        public readonly string $id,
        public readonly string $externalTenantId,
        public readonly string $name,
        public readonly string $slug,
        public readonly bool $isActive,
        public readonly string $createdAt,
        /** @var array<string, mixed>|null */
        public readonly ?array $metadata = null,
        /** E.164, e.g. "+14155550123"; null when the customer has no phone on file. */
        public readonly ?string $phone = null,
        public readonly ?string $description = null,
        /** ISO 3166-1 alpha-2, upper-case. */
        public readonly ?string $countryCode = null,
        /** The customer's billing email, or null. */
        public readonly ?string $email = null,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            externalTenantId: $data['externalTenantId'],
            name: $data['name'],
            slug: $data['slug'],
            isActive: $data['isActive'],
            createdAt: $data['createdAt'],
            metadata: $data['metadata'] ?? null,
            phone: $data['phone'] ?? null,
            description: $data['description'] ?? null,
            countryCode: $data['countryCode'] ?? null,
            email: $data['email'] ?? null,
        );
    }
}
