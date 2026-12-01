<?php

declare(strict_types=1);

namespace Crovver\Types;

/**
 * The customer fields updateTenant() may change. Pass only what changes: a field left null is not sent and stays
 * as it is. Pass '' to clear one (name cannot be cleared).
 */
class UpdateTenantRequest
{
    public function __construct(
        public readonly ?string $name = null,
        /** The customer's billing email. Replaces one your team set in the dashboard; used for billing-page sign-in. */
        public readonly ?string $email = null,
        /** With its country code, e.g. "+14155550123". A number another customer in your organization has is refused (409 PHONE_IN_USE). */
        public readonly ?string $phone = null,
        /** Up to 2000 characters. */
        public readonly ?string $description = null,
        /** ISO 3166-1 alpha-2, e.g. "US". */
        public readonly ?string $countryCode = null,
    ) {}

    /** @return array<string, string> */
    public function toArray(): array
    {
        return array_filter([
            'name'        => $this->name,
            'email'       => $this->email,
            'phone'       => $this->phone,
            'description' => $this->description,
            'countryCode' => $this->countryCode,
        ], fn($v) => $v !== null);
    }
}
