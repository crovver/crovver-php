# Changelog

## [1.11.0] - 2026-12-02
### Added
- `CreateTenantRequest::$ownerPhone`: create a customer with a phone number (with country code), with or without an email. Needs a Crovver server with migration 066.
- `Tenant::$phone`: the customer's phone (E.164), or null.
- `CreateTenantRequest::$description` and `::$countryCode`, both optional, and the same on `Tenant`. These set the rest of what the customer page shows.

## [1.0.0] - 2026-03-27
### Added
- Initial release with Tenant, Plan, Subscription, Checkout, Entitlement, and Proration support.
