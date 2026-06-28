# Opinionated ComfyUI Client

An opinionated PHP client for easily interacting with ComfyUI backends via WebSocket. Built for Laravel developers who need reliable, typed access to Stable Diffusion workflows.

## Features

- **WebSocket connection** to ComfyUI server
- **Modular pipeline system** with traits and concern-based design
- **Text-to-image support** with configurable parameters
- **Sampler & scheduler support** (50+ options)
- **Type-safe configuration** with Laravel service provider
- **Workflow publishing** for saved configurations

## Requirements

- PHP ^8.4
- Laravel ^11.0 or ^12.0
- Node.js (for ComfyUI backend)

## Installation

```bash
composer require molbal/opinionated-comfyui-client
```

Publish the configuration:

```bash
php artisan vendor:publish --tag="opinionated-comfyui-client-config"
```

## Usage

Basic client initialization:

```php
use Molbal\ComfyClient\ComfyClient;

$client = new ComfyClient('localhost:8188');

// Verify connection
if ($client->verifyConnection()) {
    echo "Connected successfully!\n";
}
```

Create a text-to-image pipeline:

```php
use Molbal\ComfyClient\Enums\Sampler;
use Molbal\ComfyClient\Enums\Scheduler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\SimpleText2ImagePipeline;

$pipeline = new SimpleText2ImagePipeline;

// Set prompt and parameters
$pipeline
    ->setPositivePrompt("A beautiful sunset")
    ->setNegativePrompt("blurry, low quality")
    ->setSampler(Sampler::DPMPP_2M)
    ->setScheduler(Scheduler::KARRAS)
    ->setSteps(20)
    ->setCFG(7.5);

// Get workflow for execution
$workflow = $pipeline->getWorkflow();
```

## Configuration

Configuration is stored in `config/opinionated-comfyui-client.php`:

```php
return [
    'server_address' => 'localhost:8188',
    'client_id' => null, // optional, generates UUID if not set
];
```

## Architecture

The client uses a modular architecture with:

- **Concrete pipelines** that load bundled workflow templates
- **Base pipelines** that guard workflow node/input mutations
- **Concern-based design** for reusable functionality (sampler, scheduler, prompts, etc.)
- **Workflow JSON generation** using a `nodes` map compatible with the pipeline setters
- **Service facade** for convenient usage within controllers

## Testing

```bash
composer test
```

## Contributing

Please see [CONTRIBUTING.md](CONTRIBUTING.md) for details.

## License

The MIT License (MIT). Please see [LICENSE.md](LICENSE.md) for more information.
