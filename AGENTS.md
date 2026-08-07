# Repository Guidance

## Project

`molbal/opinionated-comfyui-client` is a Laravel package for communicating with ComfyUI over WebSocket and HTTP. It provides a singleton `ComfyClient`, a facade, an Artisan connection-verification command, and fluent ComfyUI workflow pipelines.

## Architecture

- `src/ComfyClient.php` contains the WebSocket and HTTP client.
- `src/ComfyClientServiceProvider.php` registers the singleton, configuration, command, and workflow publishing.
- `src/Pipelines/Contracts` defines pipeline capabilities.
- `src/Pipelines/SimpleText2Image` contains bundled text-to-image workflow classes and shared mutation concerns.
- `src/Pipelines/SimpleImage2Image` extends the Flux 2 Klein pipeline with up to five URL-based reference images.
- `resources/workflows` contains the bundled ComfyUI workflow JSON files.
- `tests` contains Pest tests running through Orchestra Testbench.

Concrete pipeline classes select workflow-specific candidate node/input pairs. Shared fluent setters call `setAnyNodeInput()` so the same setter can modify equivalent inputs across workflows, such as `KSampler`, `KSamplerSelect`, `CFGGuider`, `Flux2Scheduler`, or `RandomNoise`.

## Development

- Run the full test suite with `composer test`.
- Run an individual test file with `php artisan test tests/ComfyClientTest.php`.
- Run one test with `php artisan test tests/ComfyClientTest.php --filter=can-be-instantiated`.
- Format PHP with `composer format`.
- Run static analysis with `composer analyse`.
- Verify a configured ComfyUI connection with `php artisan comfyui:verify`.

## Implementation Conventions

- Target PHP 8.4 and Laravel 11 or 12.
- Follow PSR-12 and Laravel conventions.
- Keep fluent pipeline setters typed and return `static`.
- Preserve guarded workflow mutation: throw an `InvalidArgumentException` when the expected node or input is absent rather than silently ignoring it.
- Add or update Pest tests when pipeline behavior or workflow mutation changes.
- Workflow JSON is published to `resources/workflows/opinionated-comfyui-client` under the consuming application's base path.
