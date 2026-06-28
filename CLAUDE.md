# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is an **Laravel package** (`opinionated-comfyui-client`) for interacting with ComfyUI backends via WebSocket. It uses Laravel's package tools architecture and provides:

- **WebSocket client** for real-time communication with ComfyUI
- **Modular pipeline system** using traits and concerns
- **Type-safe configuration** with service provider
- **CLI command** for connection verification
- **Facade** for convenient usage in controllers

## Architecture

```
Molbal\ComfyClient/
├── ComfyClient.php              # WebSocket client class (singleton via service provider)
├── ComfyClientServiceProvider.php # Package service provider (Laravel package tools)
├── ComfyClientVerifyCommand.php # CLI command for connection verification
├── Facades/
│   └── ComfyClient.php         # Facade for the client
└── Pipelines/
    └── SimpleText2Image/
        ├── SimpleText2ImagePipeline.php  # Main pipeline class
        ├── BaseSimpleText2ImagePipeline.php # Base class with workflow management
        └── Concerns/
            ├── HasSampler.php     # Sampler configuration
            ├── HasScheduler.php   # Scheduler configuration
            ├── HasPositivePrompt.php
            ├── HasNegativePrompt.php
            ├── HasSteps.php
            ├── HasSeed.php
            ├── HasCFG.php
            └── CanSetCheckpoint.php
```

**Key Design Patterns:**
- **Concrete pipeline over a base mutator**: `SimpleText2ImagePipeline` loads the bundled workflow, while `BaseSimpleText2ImagePipeline` owns guarded node/input updates
- **Trait-based design**: Concerns provide reusable fluent methods via `setNodeInput('ksampler', ...)`
- **Singleton**: `ComfyClient` registered via service provider
- **Type-safe enums**: `Sampler` and `Scheduler` enums for type safety

## Common Commands

### Development
- `php artisan test` — Run all tests
- `php artisan test tests/ComfyClientTest.php` — Run ComfyClient tests
- `php artisan test tests/ComfyClientTest.php --filter=can-be-instantiated` — Run specific test
- `composer test` — Run tests via Composer

### Package Commands
- `php artisan comfyui:verify` — Verify connection to ComfyUI server
- `php artisan vendor:publish --tag="opinionated-comfyui-client-config"` — Publish config

## Testing

Tests use **Pest.php** in a Laravel test environment (testbench):

```php
<?php
// tests/ComfyClientTest.php
use Molbal\ComfyClient\Tests\TestCase;
uses(TestCase::class)->in(__DIR__);

it('can be instantiated with default config', function () {
    config(['opinionated-comfyui-client.server_address' => 'localhost:8188']);
    config(['opinionated-comfyui-client.client_id' => 'test-client-id']);

    $client = new ComfyClient;

    expect($client->getServerAddress())->toBe('localhost:8188');
});
```

**Test files are in** `tests/` **directory.**

## Configuration

Config is stored in `config/opinionated-comfyui-client.php`:

```php
return [
    'server_address' => 'localhost:8188',
    'client_id' => null, // optional, generates UUID if not set
];
```

## Workflow JSON Structure

The pipeline generates a ComfyUI-compatible workflow in this structure:

```php
[
    'nodes' => [
        'ksampler' => [
            'inputs' => [
                'sampler_name' => 'dpmpp_2m',
                'scheduler' => 'karras',
                'cfg' => 7.0,
                // ...
            ]
        ],
        'load_checkpoint' => [
            'inputs' => [
                'ckpt_name' => 'sd-v1-5.safetensors'
            ]
        ],
        'prompt_positive' => [
            'inputs' => [
                'value' => 'A cat'
            ]
        ],
    ],
    'links' => [...]
]
```

## Package Dependencies

- **Laravel**: ^11.0 or ^12.0
- **Laravel Package Tools**: Spatie/Laravel-Package-Tools
- **WebSocket**: WebSocket/PHP-WebSocket
- **PHPUnit**: ^10.x (via Laravel testbench)

## Code Style

- **PSR-12** formatting (Laravel standards)
- **Nullsafe method calls** via `/** @var $this BaseSimpleText2ImagePipeline */` casts
- **Protected properties** in base classes
- **Type hints** on method parameters
- **Chainable methods** returning `static` for fluent interface

## Custom Workflow Publish Path

Configured to publish workflows to: `base_path('resources/workflows/opinionated-comfyui-client')`
