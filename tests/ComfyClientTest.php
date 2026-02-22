<?php

use Illuminate\Support\Str;
use Molbal\ComfyClient\ComfyClient;

it('can be instantiated with default config', function () {
    config(['opinionated-comfyui-client.server_address' => 'localhost:8188']);
    config(['opinionated-comfyui-client.client_id' => 'test-client-id']);

    $client = new ComfyClient;

    expect($client->getServerAddress())->toBe('localhost:8188');
    expect($client->getClientId())->toBe('test-client-id');
});

it('can override config in constructor', function () {
    $client = new ComfyClient('192.168.1.100:8188', 'custom-id');

    expect($client->getServerAddress())->toBe('192.168.1.100:8188');
    expect($client->getClientId())->toBe('custom-id');
});

it('generates a uuid if no client id is provided', function () {
    config(['opinionated-comfyui-client.client_id' => null]);

    $client = new ComfyClient;

    expect(Str::isUuid($client->getClientId()))->toBeTrue();
});

it('is registered as a singleton in the service provider', function () {
    $client1 = app(ComfyClient::class);
    $client2 = app(ComfyClient::class);

    expect($client1)->toBeInstanceOf(ComfyClient::class);
    expect($client1)->toBe($client2);
});
