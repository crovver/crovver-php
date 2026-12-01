<?php

use Crovver\Types\CreateTenantRequest;
use Crovver\Types\Tenant;

it('sends ownerPhone when given, so a customer can be created with a phone and no email', function () {
    $body = (new CreateTenantRequest(
        externalTenantId: 'm_1',
        name: 'Stamp Shop',
        externalUserId: 'u_1',
        ownerPhone: '+1 415-555-0123',
    ))->toArray();

    expect($body)->toBe([
        'externalTenantId' => 'm_1',
        'name' => 'Stamp Shop',
        'externalUserId' => 'u_1',
        'ownerPhone' => '+1 415-555-0123',
    ]);
});

it('leaves ownerPhone out when not given, so existing calls send the same body as before', function () {
    $body = (new CreateTenantRequest(
        externalTenantId: 'm_1',
        name: 'Stamp Shop',
        externalUserId: 'u_1',
        ownerEmail: 'ops@shop.test',
    ))->toArray();

    expect($body)->not->toHaveKey('ownerPhone');
    expect($body['ownerEmail'])->toBe('ops@shop.test');
});

it('keeps every earlier positional argument in place', function () {
    $request = new CreateTenantRequest('m_1', 'Stamp Shop', 'u_1', 'ops@shop.test', 'Ada', 'stamp-shop', ['k' => 'v']);
    expect($request->slug)->toBe('stamp-shop');
    expect($request->metadata)->toBe(['k' => 'v']);
    expect($request->ownerPhone)->toBeNull();
});

it('reads phone from a tenant response, and null from an older server that does not send it', function () {
    $base = ['id' => 't', 'externalTenantId' => 'm_1', 'name' => 'N', 'slug' => 's', 'isActive' => true, 'createdAt' => '2026-12-01'];
    expect(Tenant::fromArray($base + ['phone' => '+14155550123'])->phone)->toBe('+14155550123');
    expect(Tenant::fromArray($base)->phone)->toBeNull();
});

it('sends description and countryCode when given, and leaves them out otherwise', function () {
    $body = (new CreateTenantRequest(
        externalTenantId: 'm_1',
        name: 'Stamp Shop',
        externalUserId: 'u_1',
        description: 'Wholesale stamps',
        countryCode: 'US',
    ))->toArray();
    expect($body['description'])->toBe('Wholesale stamps');
    expect($body['countryCode'])->toBe('US');

    $plain = (new CreateTenantRequest(externalTenantId: 'm_1', name: 'N', externalUserId: 'u_1'))->toArray();
    expect($plain)->not->toHaveKeys(['description', 'countryCode']);
});

it('reads description and countryCode from a tenant response, null when absent', function () {
    $base = ['id' => 't', 'externalTenantId' => 'm_1', 'name' => 'N', 'slug' => 's', 'isActive' => true, 'createdAt' => '2026-12-01'];
    $tenant = Tenant::fromArray($base + ['description' => 'D', 'countryCode' => 'US']);
    expect([$tenant->description, $tenant->countryCode])->toBe(['D', 'US']);
    expect(Tenant::fromArray($base)->countryCode)->toBeNull();
});
