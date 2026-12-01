<?php

declare(strict_types=1);

namespace Crovver;

use Crovver\Types\AddonPurchaseResponse;
use Crovver\Types\AllocateSeatRequest;
use Crovver\Types\AllocateSeatResponse;
use Crovver\Types\BulkAllocateSeatsRequest;
use Crovver\Types\BulkAllocateSeatsResponse;
use Crovver\Types\GetAllocationsResponse;
use Crovver\Types\GetSeatCountResponse;
use Crovver\Types\CheckUsageLimitResponse;
use Crovver\Types\ConsumeResponse;
use Crovver\Types\CreateCheckoutSessionRequest;
use Crovver\Types\CreateCheckoutSessionResponse;
use Crovver\Types\CreateTenantRequest;
use Crovver\Types\CreateTenantResponse;
use Crovver\Types\GetPlansResponse;
use Crovver\Types\CancelSubscriptionResponse;
use Crovver\Types\GetInvoicesResponse;
use Crovver\Types\GetSubscriptionsResponse;
use Crovver\Types\ProrationCheckoutResponse;
use Crovver\Types\GetSupportedProvidersResponse;
use Crovver\Types\GetTenantResponse;
use Crovver\Types\UpdateTenantRequest;
use Crovver\Types\UpdateTenantResponse;
use Crovver\Types\RecordUsageResponse;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;

class CrovverClient
{
    private Client $http;
    private CrovverConfig $config;

    private const BASE_DELAY_MS   = 1000;
    private const MAX_DELAY_MS    = 30000;

    public function __construct(CrovverConfig $config)
    {
        $this->config = $config;
        $this->http   = new Client([
            'base_uri'              => $config->baseUrl,
            'timeout'               => $config->timeout,
            'http_errors'           => false,
            RequestOptions::HEADERS => [
                'Authorization' => 'Bearer ' . $config->apiKey,
                'Content-Type'  => 'application/json',
                'Accept'        => 'application/json',
            ],
        ]);
    }

    // -------------------------------------------------------------------------
    // Tenant Management
    // -------------------------------------------------------------------------

    public function createTenant(CreateTenantRequest $request): CreateTenantResponse
    {
        $data = $this->post('/api/public/tenants', $request->toArray(), retry: true);
        return CreateTenantResponse::fromArray($data);
    }

    /**
     * Update a customer you created: its name, email, phone, description or country. Only the fields set on the
     * request are sent; '' clears one.
     *
     * @throws CrovverError 404 TENANT_NOT_FOUND, 409 PHONE_IN_USE, 400 VALIDATION_ERROR (also when nothing is set)
     */
    public function updateTenant(string $externalTenantId, UpdateTenantRequest $request): UpdateTenantResponse
    {
        $data = $this->patch('/api/public/tenants/' . rawurlencode($externalTenantId), $request->toArray(), retry: true);
        return UpdateTenantResponse::fromArray($data);
    }

    public function getTenant(string $externalTenantId): GetTenantResponse
    {
        $data = $this->get('/api/public/tenants', ['externalTenantId' => $externalTenantId], retry: true);
        return GetTenantResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Plans
    // -------------------------------------------------------------------------

    public function getPlans(): GetPlansResponse
    {
        $data = $this->get('/api/public/plans', [], retry: true);
        return GetPlansResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Subscriptions
    // -------------------------------------------------------------------------

    public function getSubscriptions(string $requestingEntityId): GetSubscriptionsResponse
    {
        $data = $this->get('/api/public/subscriptions', ['requestingEntityId' => $requestingEntityId], retry: true);
        return GetSubscriptionsResponse::fromArray($data);
    }

    public function cancelSubscription(
        string $subscriptionId,
        string $externalTenantId,
        string $reason,
        ?string $feedback = null,
    ): CancelSubscriptionResponse {
        $body = array_filter([
            'externalTenantId' => $externalTenantId,
            'reason'           => $reason,
            'feedback'         => $feedback,
        ], fn($v) => $v !== null && $v !== '');

        $data = $this->post("/api/public/subscriptions/{$subscriptionId}/cancel", $body, retry: false);
        return CancelSubscriptionResponse::fromArray($data);
    }

    public function getInvoices(string $externalTenantId): GetInvoicesResponse
    {
        $data = $this->get('/api/public/billing/invoices', ['externalTenantId' => $externalTenantId], retry: true);
        return GetInvoicesResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Checkout  (NOT retried — avoids duplicate payments)
    // -------------------------------------------------------------------------

    public function createCheckoutSession(CreateCheckoutSessionRequest $request): CreateCheckoutSessionResponse
    {
        $data = $this->post('/api/public/checkout', $request->toArray(), retry: false);
        return CreateCheckoutSessionResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Entitlements
    // -------------------------------------------------------------------------

    public function canAccess(string $requestingEntityId, string $featureKey = '', ?string $productSlug = null): bool
    {
        $payload = ['requestingEntityId' => $requestingEntityId];
        if ($featureKey !== '') {
            $payload['featureKey'] = $featureKey;
        }
        if ($productSlug !== null) {
            $payload['productSlug'] = $productSlug;
        }

        $data = $this->post('/api/public/can-access', $payload, retry: true);

        return (bool) ($data['canAccess'] ?? false);
    }

    /**
     * @deprecated Use getCreditsBalance() / consumeCredits() instead — recordUsage will be removed in a future release.
     *             The credits system provides idempotency, pool balances, and consumption tracking
     *             in one unified API. See: $client->consumeCredits(...)
     *
     * @param array<string, mixed> $metadata
     */
    public function recordUsage(
        string $requestingEntityId,
        string $metric,
        int $value = 1,
        array $metadata = [],
        ?string $productSlug = null
    ): RecordUsageResponse {
        $body = array_filter([
            'requestingEntityId' => $requestingEntityId,
            'metric'             => $metric,
            'value'              => $value,
            'metadata'           => $metadata ?: null,
            'productSlug'        => $productSlug,
        ], fn($v) => $v !== null);

        $data = $this->post('/api/public/record-usage', $body, retry: true);
        return RecordUsageResponse::fromArray($data);
    }

    /**
     * @deprecated Use getCreditsBalance() instead — checkUsageLimit will be removed in a future release.
     *             The credits system returns full pool balances with base + addon breakdowns.
     *             See: $client->getCreditsBalance($externalTenantId)
     */
    public function checkUsageLimit(string $requestingEntityId, string $metric, ?string $productSlug = null): CheckUsageLimitResponse
    {
        $body = array_filter([
            'requestingEntityId' => $requestingEntityId,
            'metric'             => $metric,
            'productSlug'        => $productSlug,
        ], fn($v) => $v !== null);

        $data = $this->post('/api/public/check-usage-limit', $body, retry: true);

        return CheckUsageLimitResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Capacity Allocation
    // -------------------------------------------------------------------------

    public function allocateSeat(AllocateSeatRequest $request): AllocateSeatResponse
    {
        $data = $this->post('/api/public/capacity/allocate', $request->toArray(), retry: false);
        return AllocateSeatResponse::fromArray($data);
    }

    /**
     * Allocate multiple users to a tenant in one call.
     *
     * Users are inserted up to the subscription's current capacity_units.
     * Users beyond that limit are returned in $response->rejected — no proration
     * is triggered. Upgrade capacity first, then call this again.
     *
     * Already-active users are silently skipped (idempotent).
     *
     * @example
     * ```php
     * use Crovver\Types\BulkAllocateSeatsRequest;
     * use Crovver\Types\BulkAllocateSeatUser;
     *
     * $result = $crovver->bulkAllocateSeats(new BulkAllocateSeatsRequest(
     *     requestingEntityId: 'company-123',
     *     users: [
     *         new BulkAllocateSeatUser('user-1', 'alice@co.com', 'Alice'),
     *         new BulkAllocateSeatUser('user-2', 'bob@co.com',   'Bob'),
     *         new BulkAllocateSeatUser('user-3', 'carol@co.com', 'Carol'),
     *     ],
     * ));
     *
     * echo count($result->allocated) . ' allocated';
     *
     * if (count($result->rejected) > 0) {
     *     // Capacity full — upgrade subscription, then retry
     * }
     * ```
     */
    public function bulkAllocateSeats(BulkAllocateSeatsRequest $request): BulkAllocateSeatsResponse
    {
        $data = $this->post('/api/public/capacity/bulk-allocate', $request->toArray(), retry: false);
        return BulkAllocateSeatsResponse::fromArray($data);
    }

    /**
     * List capacity allocations for a tenant.
     *
     * Returns the users allocated to the tenant's active subscription,
     * along with a capacity summary and pagination metadata.
     *
     * @param string $requestingEntityId  External tenant ID
     * @param string $status              'active' | 'removed' | 'all'  (default: 'active')
     * @param int    $page                1-based page number            (default: 1)
     * @param int    $limit               Page size, max 100             (default: 50)
     *
     * @example
     * ```php
     * // Active users, first page
     * $result = $crovver->getAllocations('company-123');
     * foreach ($result->allocations as $user) {
     *     echo $user->externalUserId . ' — ' . $user->email;
     * }
     *
     * // All users, page 2
     * $page2 = $crovver->getAllocations('company-123', status: 'all', page: 2, limit: 25);
     * echo $page2->pagination->total . ' total users';
     * ```
     */
    public function getAllocations(
        string $requestingEntityId,
        string $status = 'active',
        int    $page   = 1,
        int    $limit  = 50,
    ): GetAllocationsResponse {
        $data = $this->get('/api/public/capacity/allocations', [
            'requestingEntityId' => $requestingEntityId,
            'status'             => $status,
            'page'               => $page,
            'limit'              => $limit,
        ], retry: true);
        return GetAllocationsResponse::fromArray($data);
    }

    public function getSeatCount(string $requestingEntityId): GetSeatCountResponse
    {
        $data = $this->post('/api/public/capacity/count', ['requestingEntityId' => $requestingEntityId], retry: true);
        return GetSeatCountResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Proration
    // -------------------------------------------------------------------------

    /**
     * Confirm proration and create a checkout session for seat capacity upgrades.
     *
     * After the user confirms the prorated charge, call this to get a payment
     * checkout URL. Capacity is upgraded after payment confirmation via webhook.
     *
     * @param string      $externalTenantId  External tenant ID
     * @param int         $newCapacity         Total seat count after upgrade
     * @param string|null $planId              Plan ID (required when tenant has multiple active plans)
     * @param string|null $successUrl          Redirect URL on successful payment
     * @param string|null $cancelUrl           Redirect URL on cancelled payment
     */
    public function createProrationCheckout(
        string $externalTenantId,
        int $newCapacity,
        ?string $planId = null,
        ?string $successUrl = null,
        ?string $cancelUrl = null,
    ): ProrationCheckoutResponse {
        $body = array_filter([
            'externalTenantId' => $externalTenantId,
            'newCapacity'        => $newCapacity,
            'planId'             => $planId,
            'successUrl'         => $successUrl,
            'cancelUrl'          => $cancelUrl,
        ], fn($v) => $v !== null && $v !== '');

        $data = $this->post('/api/public/capacity/proration-checkout', $body, retry: false);
        return ProrationCheckoutResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Credits  (preferred — replaces recordUsage / checkUsageLimit)
    // -------------------------------------------------------------------------

    /**
     * Get credit pool balances for a tenant.
     * Returns all pools (base + addon) with remaining, limit, and expiry info.
     *
     * Prefer this over the deprecated checkUsageLimit().
     *
     * @return array<string, mixed>  Keyed by pool_key, each value is a PoolBalance array
     */
    public function getCreditsBalance(
        string $externalTenantId,
        ?string $subscriptionId = null,
        ?string $productSlug = null,
    ): array {
        $params = ['tenantId' => $externalTenantId];
        if ($subscriptionId !== null) {
            $params['subscriptionId'] = $subscriptionId;
        }
        if ($productSlug !== null) {
            $params['productSlug'] = $productSlug;
        }
        return $this->get('/api/public/credits/balance', $params, retry: true);
    }

    /**
     * Consume credits from a named pool. Idempotent — safe to retry with the
     * same idempotencyKey; the second call returns the original result.
     *
     * Prefer this over the deprecated recordUsage().
     *
     * @param array<string, mixed>|null $metadata
     */
    public function consumeCredits(
        string $tenantId,
        string $poolKey,
        int $amount,
        string $idempotencyKey,
        ?array $metadata = null,
        ?string $subscriptionId = null,
        ?string $productSlug = null,
    ): ConsumeResponse {
        $body = array_filter([
            'tenantId'       => $tenantId,
            'poolKey'        => $poolKey,
            'amount'         => $amount,
            'idempotencyKey' => $idempotencyKey,
            'metadata'       => $metadata,
            'subscriptionId' => $subscriptionId,
            'productSlug'    => $productSlug,
        ], fn($v) => $v !== null);

        $data = $this->post('/api/public/credits/consume', $body, retry: false);
        return ConsumeResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Addons
    // -------------------------------------------------------------------------

    /**
     * List addons available for purchase by a tenant, filtered to those with
     * pricing in the tenant's subscription currency.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listAvailableAddons(string $externalTenantId): array
    {
        return array_values($this->get(
            '/api/public/tenants/' . rawurlencode($externalTenantId) . '/addons/available',
            [],
            retry: true
        ));
    }

    /**
     * Initiate an addon purchase checkout. Idempotent — passing the same
     * idempotencyKey returns the original result without creating a duplicate.
     *
     * @param array<string, mixed>|null $metadata
     */
    public function purchaseAddon(
        string $externalTenantId,
        string $addonId,
        string $currency,
        string $idempotencyKey,
        ?int $qty = null,
        ?string $successUrl = null,
        ?string $cancelUrl = null,
        ?array $metadata = null,
    ): AddonPurchaseResponse {
        $body = array_filter([
            'addonId'        => $addonId,
            'currency'       => $currency,
            'idempotencyKey' => $idempotencyKey,
            'qty'            => $qty,
            'successUrl'     => $successUrl,
            'cancelUrl'      => $cancelUrl,
            'metadata'       => $metadata,
        ], fn($v) => $v !== null);

        $data = $this->post(
            '/api/public/tenants/' . rawurlencode($externalTenantId) . '/addons/purchase',
            $body,
            retry: false
        );
        return AddonPurchaseResponse::fromArray($data);
    }

    /**
     * Get addon credit balances for a tenant, grouped by pool_key.
     * Only returns pools where addon credits are remaining (> 0).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActiveAddonCredits(string $externalTenantId, ?string $subscriptionId = null): array
    {
        $params = $subscriptionId !== null ? ['subscriptionId' => $subscriptionId] : [];
        return array_values($this->get(
            '/api/public/tenants/' . rawurlencode($externalTenantId) . '/addons/active',
            $params,
            retry: true
        ));
    }

    // -------------------------------------------------------------------------
    // Payment Providers
    // -------------------------------------------------------------------------

    public function getSupportedProviders(): GetSupportedProvidersResponse
    {
        $data = $this->get('/api/public/supported-providers', [], retry: true);
        return GetSupportedProvidersResponse::fromArray($data);
    }

    // -------------------------------------------------------------------------
    // Internal HTTP helpers
    // -------------------------------------------------------------------------

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function get(string $path, array $query = [], bool $retry = true): array
    {
        return $this->request('GET', $path, query: $query, retry: $retry);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function post(string $path, array $body = [], bool $retry = true): array
    {
        return $this->request('POST', $path, body: $body, retry: $retry);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function patch(string $path, array $body = [], bool $retry = true): array
    {
        return $this->request('PATCH', $path, body: $body, retry: $retry);
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function request(
        string $method,
        string $path,
        array $query = [],
        array $body = [],
        bool $retry = true
    ): array {
        $options = [];

        if ($query) {
            $options[RequestOptions::QUERY] = $query;
        }

        if ($body) {
            $options[RequestOptions::JSON] = $body;
        }

        $maxAttempts = $retry ? max(1, $this->config->maxRetries) : 1;

        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $this->log("→ {$method} {$path}", $body ?: $query);

                $response   = $this->http->request($method, $path, $options);
                $statusCode = $response->getStatusCode();
                $raw        = json_decode((string) $response->getBody(), true) ?? [];

                $this->log("← {$statusCode} {$path}");

                // Unwrap ApiResponse envelope
                if (isset($raw['success'])) {
                    if ($raw['success'] === false) {
                        $errMsg  = $raw['error']['message'] ?? 'Unknown API error';
                        $errCode = $raw['error']['code'] ?? null;
                        throw new CrovverError($errMsg, $statusCode, $errCode);
                    }
                    return $raw['data'] ?? $raw;
                }

                if ($statusCode >= 400) {
                    $errMsg = $raw['message'] ?? $raw['error'] ?? "HTTP {$statusCode}";
                    throw new CrovverError((string) $errMsg, $statusCode);
                }

                return $raw;

            } catch (CrovverError $e) {
                if (!$retry || !$e->isRetryable() || $attempt >= $maxAttempts) {
                    throw $e;
                }
                $this->sleep($attempt);

            } catch (ConnectException $e) {
                if (!$retry || $attempt >= $maxAttempts) {
                    throw new CrovverError('Network error: ' . $e->getMessage(), null, null, $e);
                }
                $this->sleep($attempt);

            } catch (RequestException $e) {
                $status = $e->getResponse()?->getStatusCode();
                if (!$retry || !CrovverError::isRetryableStatus($status) || $attempt >= $maxAttempts) {
                    throw new CrovverError($e->getMessage(), $status, null, $e);
                }
                $this->sleep($attempt);
            }
        }

        throw new CrovverError('Max retries exceeded');
    }

    private function sleep(int $attempt): void
    {
        // Exponential backoff with ±25% jitter
        $base   = self::BASE_DELAY_MS * (2 ** ($attempt - 1));
        $jitter = $base * 0.25 * (mt_rand() / mt_getrandmax() * 2 - 1);
        $delay  = (int) min($base + $jitter, self::MAX_DELAY_MS);

        $this->log("Retrying in {$delay}ms (attempt {$attempt})");
        usleep($delay * 1000);
    }

    /** @param array<string, mixed> $context */
    private function log(string $message, array $context = []): void
    {
        if (!$this->config->debug) {
            return;
        }

        if ($this->config->logger !== null) {
            ($this->config->logger)($message, $context);
            return;
        }

        $extra = $context ? ' ' . json_encode($context) : '';
        echo "[Crovver SDK] {$message}{$extra}" . PHP_EOL;
    }
}
