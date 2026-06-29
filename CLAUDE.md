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
        ├── Flux2Klein4BText2ImagePipeline.php
        ├── Flux2Klein9BText2ImagePipeline.php
        ├── Ideogram4Text2ImagePipeline.php
        ├── Krea2Text2ImagePipeline.php
        ├── ZImageTurboText2ImagePipeline.php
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
- **Concrete pipeline over a base mutator**: text-to-image pipeline classes load bundled workflows, while `BaseSimpleText2ImagePipeline` owns guarded node/input updates
- **Candidate-map setters**: concerns call `setAnyNodeInput()` so one fluent setter can target `KSampler`, `KSamplerSelect`, `CFGGuider`, `Flux2Scheduler`, `RandomNoise`, and similar workflow-specific nodes
- **Trait-based design**: Concerns provide reusable fluent methods for prompts, sampler, scheduler, seed, steps, CFG, model loaders, and LoRA slots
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

Pipelines generate ComfyUI-compatible workflows with top-level prompt nodes:

```php
[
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
]
```

Each concrete pipeline declares the node/property candidates for its workflow. For example, SDXL maps `setSeed()` to `ksampler.seed`, Flux 2 maps it to `RandomNoise.noise_seed`, and Ideogram 4 maps `setCFG()` to both its CFG override and dual-model guider. Ideogram 4 has separate positive and negative model loaders, so use `setModel()`, `setNegativeModel()`, `setLora()`, and `setNegativeModelLora()` when customizing both sides.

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
