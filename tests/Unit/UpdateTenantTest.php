<?php

use Crovver\Types\UpdateTenantRequest;
use Crovver\Types\UpdateTenantResponse;

it('sends only the fields that are set, so the others stay as they are', function () {
    $body = (new UpdateTenantRequest(phone: '+14155550123', countryCode: 'US'))->toArray();
    expect($body)->toBe(['phone' => '+14155550123', 'countryCode' => 'US']);
});

it("sends '' to clear a field", function () {
    $body = (new UpdateTenantRequest(email: ''))->toArray();
    expect($body)->toBe(['email' => '']);
});

it('sends nothing when nothing is set (the server answers 400)', function () {
    expect((new UpdateTenantRequest())->toArray())->toBe([]);
});

it('reads the updated tenant, email included', function () {
    $response = UpdateTenantResponse::fromArray(['tenant' => [
        'id' => 't-1', 'externalTenantId' => 'm_1', 'name' => 'N', 'slug' => 's', 'isActive' => true,
        'createdAt' => '2026-12-01', 'email' => 'owner@shop.test', 'phone' => '+14155550123',
    ]]);
    expect($response->tenant->email)->toBe('owner@shop.test');
    expect($response->tenant->phone)->toBe('+14155550123');
});
