<?php

use Molbal\ComfyClient\ComfyClient;
use Molbal\ComfyClient\Pipelines\SimpleImage2Image\Flux2Klein4BImage2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleImage2Image\Flux2Klein9BImage2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleImage2Image\SimpleImage2ImagePipeline;

it('loads flux image to image workflows with semantic node ids', function (string $workflow_file) {
    $workflow = json_decode(file_get_contents(__DIR__."/../resources/workflows/{$workflow_file}"), true, flags: JSON_THROW_ON_ERROR);

    expect($workflow)
        ->not->toHaveKey('nodes')
        ->and(array_keys($workflow))
        ->not->toContain('16', '17', '46', '56')
        ->and($workflow)
        ->toHaveKeys([
            'vae_loader',
            'unet_loader',
            'clip_loader',
            'sampler_select',
            'random_noise',
            'cfg_guider',
            'flux2_scheduler',
            'text_encode_positive',
            'reference_image_size',
            'reference_image_1',
            'reference_image_2',
            'reference_image_3',
            'reference_image_4',
            'reference_image_5',
            'reference_vae_encode_1',
            'reference_vae_encode_5',
            'reference_latent_1',
            'reference_latent_5',
            'save_image_websocket',
        ])
        ->and($workflow['reference_image_size']['inputs']['image'][0])->toBe('reference_image_1')
        ->and($workflow['reference_vae_encode_5']['inputs']['pixels'][0])->toBe('reference_image_5')
        ->and($workflow['cfg_guider']['inputs']['positive'][0])->toBe('reference_latent_5');
})->with([
    'flux 2 klein 4b image to image' => 'flux2klein_4b_d_i2i.json',
    'flux 2 klein 9b image to image' => 'flux2klein_9b_d_i2i.json',
]);

it('updates flux image to image workflow inputs', function (string $pipeline_class, string $model) {
    $pipeline = (new $pipeline_class)
        ->setPositivePrompt('Keep the composition and render as watercolor')
        ->setCFG(2)
        ->setSampler('euler')
        ->setSteps(9)
        ->setSeed(123)
        ->setModel($model)
        ->setClip('clip.gguf')
        ->setVAE('vae.safetensors')
        ->setLora('style.safetensors', 0.75)
        ->setInputImageUrl('https://example.com/reference-1.png')
        ->setInputImageUrls([
            2 => 'https://example.com/reference-2.png',
            3 => 'https://example.com/reference-3.png',
            4 => 'https://example.com/reference-4.png',
            5 => 'https://example.com/reference-5.png',
        ]);

    $workflow = $pipeline->getWorkflow();

    expect($pipeline->getInputImageCount())->toBe(5)
        ->and($workflow['text_encode_positive']['inputs']['text'])->toBe('Keep the composition and render as watercolor')
        ->and($workflow['cfg_guider']['inputs']['cfg'])->toBe(2)
        ->and($workflow['sampler_select']['inputs']['sampler_name'])->toBe('euler')
        ->and($workflow['flux2_scheduler']['inputs']['steps'])->toBe(9)
        ->and($workflow['random_noise']['inputs']['noise_seed'])->toBe(123)
        ->and($workflow['unet_loader']['inputs']['unet_name'])->toBe($model)
        ->and($workflow['clip_loader']['inputs']['clip_name'])->toBe('clip.gguf')
        ->and($workflow['vae_loader']['inputs']['vae_name'])->toBe('vae.safetensors')
        ->and($workflow['reference_image_1']['inputs']['url'])->toBe('https://example.com/reference-1.png')
        ->and($workflow['reference_image_2']['inputs']['url'])->toBe('https://example.com/reference-2.png')
        ->and($workflow['reference_image_3']['inputs']['url'])->toBe('https://example.com/reference-3.png')
        ->and($workflow['reference_image_4']['inputs']['url'])->toBe('https://example.com/reference-4.png')
        ->and($workflow['reference_image_5']['inputs']['url'])->toBe('https://example.com/reference-5.png')
        ->and($workflow['lora_loader']['inputs']['lora_1'])->toBe([
            'on' => true,
            'lora' => 'style.safetensors',
            'strength' => 0.75,
        ]);
})->with([
    'flux 2 klein 4b image to image' => [Flux2Klein4BImage2ImagePipeline::class, 'flux-2-klein-4b-Q8_0.gguf'],
    'flux 2 klein 9b image to image' => [Flux2Klein9BImage2ImagePipeline::class, 'flux-2-klein-9b-Q8_0.gguf'],
]);

it('prunes inactive image to image reference nodes from the returned workflow', function () {
    $pipeline = (new SimpleImage2ImagePipeline)
        ->setInputImageUrls([
            'https://example.com/reference-1.png',
            'https://example.com/reference-2.png',
        ]);

    $workflow = $pipeline->getWorkflow();

    expect($pipeline->getInputImageCount())->toBe(2)
        ->and($workflow)->toHaveKeys([
            'reference_image_1',
            'reference_image_2',
            'reference_vae_encode_1',
            'reference_vae_encode_2',
            'reference_latent_1',
            'reference_latent_2',
        ])
        ->and($workflow)->not->toHaveKeys([
            'reference_image_3',
            'reference_image_4',
            'reference_image_5',
            'reference_vae_encode_3',
            'reference_vae_encode_4',
            'reference_vae_encode_5',
            'reference_latent_3',
            'reference_latent_4',
            'reference_latent_5',
        ])
        ->and($workflow['reference_latent_1']['inputs']['conditioning'])->toBe(['text_encode_positive', 0])
        ->and($workflow['reference_latent_2']['inputs']['conditioning'])->toBe(['reference_latent_1', 0])
        ->and($workflow['cfg_guider']['inputs']['positive'])->toBe(['reference_latent_2', 0]);
});

it('keeps image to image output size linked to the first reference image by default', function () {
    $workflow = (new SimpleImage2ImagePipeline)
        ->setInputImageUrl('https://example.com/reference.png')
        ->getWorkflow();

    expect($workflow['flux2_scheduler']['inputs']['width'])->toBe(['reference_image_size', 0])
        ->and($workflow['flux2_scheduler']['inputs']['height'])->toBe(['reference_image_size', 1])
        ->and($workflow['empty_latent_image']['inputs']['width'])->toBe(['reference_image_size', 0])
        ->and($workflow['empty_latent_image']['inputs']['height'])->toBe(['reference_image_size', 1]);
});

it('overrides image to image output size by replacing image size links', function () {
    $workflow = (new SimpleImage2ImagePipeline)
        ->setInputImageUrl('https://example.com/reference.png')
        ->setOutputImageSize(1344, 768)
        ->getWorkflow();

    expect($workflow['flux2_scheduler']['inputs']['width'])->toBe(1344)
        ->and($workflow['flux2_scheduler']['inputs']['height'])->toBe(768)
        ->and($workflow['empty_latent_image']['inputs']['width'])->toBe(1344)
        ->and($workflow['empty_latent_image']['inputs']['height'])->toBe(768);
});

it('provides a simple image to image default pipeline', function () {
    $workflow = (new SimpleImage2ImagePipeline)
        ->setInputImageUrl('https://example.com/default.png')
        ->getWorkflow();

    expect($workflow['unet_loader']['inputs']['unet_name'])->toBe('flux-2-klein-4b-Q8_0.gguf')
        ->and($workflow['reference_image_1']['inputs']['url'])->toBe('https://example.com/default.png');
});

it('validates image to image input image URLs and slots', function () {
    (new SimpleImage2ImagePipeline)->setInputImageUrl('C:/local/file.png');
})->throws(InvalidArgumentException::class, 'Input image URL must be an absolute HTTP or HTTPS URL.');

it('throws when too many image to image inputs are provided', function () {
    (new SimpleImage2ImagePipeline)->setInputImageUrls([
        'https://example.com/1.png',
        'https://example.com/2.png',
        'https://example.com/3.png',
        'https://example.com/4.png',
        'https://example.com/5.png',
        'https://example.com/6.png',
    ]);
})->throws(InvalidArgumentException::class, 'Too many input image URLs provided for this workflow.');

it('requires at least one image to image input image URL when setting input image URLs', function () {
    (new SimpleImage2ImagePipeline)->setInputImageUrls([]);
})->throws(InvalidArgumentException::class, 'At least one input image URL is required.');

it('queues image to image pipelines through the generic workflow contract', function () {
    $client = new class('localhost:8188') extends ComfyClient
    {
        public array $jsonRequests = [];

        protected function requestJson(string $method, string $path, array $query = [], ?array $payload = null): array
        {
            $this->jsonRequests[] = compact('method', 'path', 'query', 'payload');

            return ['prompt_id' => 'i2i-prompt'];
        }
    };

    $pipeline = (new SimpleImage2ImagePipeline)
        ->setInputImageUrl('https://example.com/input.png');

    $result = $client->queuePrompt($pipeline, 'client-123');

    expect($result)->toBe(['prompt_id' => 'i2i-prompt'])
        ->and($client->jsonRequests[0]['payload']['prompt']['reference_image_1']['inputs']['url'])
        ->toBe('https://example.com/input.png');
});
