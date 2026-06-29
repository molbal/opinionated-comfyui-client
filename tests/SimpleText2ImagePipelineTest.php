<?php

use Molbal\ComfyClient\Enums\Sampler;
use Molbal\ComfyClient\Enums\Scheduler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Flux2Klein4BText2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Flux2Klein9BText2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Ideogram4Text2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Krea2Text2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\SimpleText2ImagePipeline;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\ZImageTurboText2ImagePipeline;

it('loads the bundled ComfyUI prompt workflow with top level nodes', function () {
    $workflow = (new SimpleText2ImagePipeline)->getWorkflow();

    expect($workflow)
        ->not->toHaveKey('nodes')
        ->and($workflow)
        ->toHaveKeys([
            'prompt_positive',
            'prompt_negative',
            'ksampler',
            'load_checkpoint',
            'empty_latent_image',
        ]);
});

it('updates simple text to image workflow inputs fluently', function () {
    $workflow = (new SimpleText2ImagePipeline)
        ->setPositivePrompt('A beautiful sunset')
        ->setNegativePrompt('blurry, low quality')
        ->setSampler(Sampler::DPMPP_2M)
        ->setScheduler(Scheduler::KARRAS)
        ->setSteps(20)
        ->setSeed(123456)
        ->setCFG(7.5)
        ->setCheckpoint('model.safetensors')
        ->setOutputImageSize(1024, 768)
        ->getWorkflow();

    expect($workflow['prompt_positive']['inputs']['value'])->toBe('A beautiful sunset')
        ->and($workflow['prompt_negative']['inputs']['value'])->toBe('blurry, low quality')
        ->and($workflow['ksampler']['inputs']['sampler_name'])->toBe('dpmpp_2m')
        ->and($workflow['ksampler']['inputs']['scheduler'])->toBe('karras')
        ->and($workflow['ksampler']['inputs']['steps'])->toBe(20)
        ->and($workflow['ksampler']['inputs']['seed'])->toBe(123456)
        ->and($workflow['ksampler']['inputs']['cfg'])->toBe(7.5)
        ->and($workflow['load_checkpoint']['inputs']['ckpt_name'])->toBe('model.safetensors')
        ->and($workflow['empty_latent_image']['inputs']['width'])->toBe(1024)
        ->and($workflow['empty_latent_image']['inputs']['height'])->toBe(768);
});

it('updates flux 2 klein workflow node variants', function (string $pipeline_class, string $model) {
    $workflow = (new $pipeline_class)
        ->setPositivePrompt('A crystalline city at dawn')
        ->setCFG(2)
        ->setSampler('euler')
        ->setSteps(9)
        ->setSeed(123)
        ->setOutputImageSize(1024, 1536)
        ->setModel($model)
        ->setClip('clip.gguf')
        ->setVAE('vae.safetensors')
        ->setLora('style.safetensors', 0.75)
        ->getWorkflow();

    expect($workflow['text_encode_positive']['inputs']['text'])->toBe('A crystalline city at dawn')
        ->and($workflow['cfg_guider']['inputs']['cfg'])->toBe(2)
        ->and($workflow['sampler_select']['inputs']['sampler_name'])->toBe('euler')
        ->and($workflow['flux2_scheduler']['inputs']['steps'])->toBe(9)
        ->and($workflow['random_noise']['inputs']['noise_seed'])->toBe(123)
        ->and($workflow['flux2_scheduler']['inputs']['width'])->toBe(1024)
        ->and($workflow['empty_latent_image']['inputs']['width'])->toBe(1024)
        ->and($workflow['flux2_scheduler']['inputs']['height'])->toBe(1536)
        ->and($workflow['empty_latent_image']['inputs']['height'])->toBe(1536)
        ->and($workflow['unet_loader']['inputs']['unet_name'])->toBe($model)
        ->and($workflow['clip_loader']['inputs']['clip_name'])->toBe('clip.gguf')
        ->and($workflow['vae_loader']['inputs']['vae_name'])->toBe('vae.safetensors')
        ->and($workflow['lora_loader']['inputs']['lora_1'])->toBe([
            'on' => true,
            'lora' => 'style.safetensors',
            'strength' => 0.75,
        ]);
})->with([
    'flux 2 klein 4b' => [Flux2Klein4BText2ImagePipeline::class, 'flux-2-klein-4b-Q8_0.gguf'],
    'flux 2 klein 9b' => [Flux2Klein9BText2ImagePipeline::class, 'flux-2-klein-9b-Q8_0.gguf'],
]);

it('updates ideogram 4 dual model workflow inputs', function () {
    $workflow = (new Ideogram4Text2ImagePipeline)
        ->setPositivePrompt('Editorial fashion portrait')
        ->setCFG(4)
        ->setSampler('gradient_estimation')
        ->setSteps(16)
        ->setSeed(456)
        ->setModel('ideogram4_primary.safetensors')
        ->setNegativeModel('ideogram4_unconditional.safetensors')
        ->setClip('qwen.gguf')
        ->setVAE('flux2-vae.safetensors')
        ->setLora('primary-lora.safetensors', 0.8)
        ->setNegativeModelLora('negative-lora.safetensors', 0.5)
        ->getWorkflow();

    expect($workflow['prompt_positive']['inputs']['value'])->toBe('Editorial fashion portrait')
        ->and($workflow['cfg_override']['inputs']['cfg'])->toBe(4)
        ->and($workflow['dual_model_guider']['inputs']['cfg'])->toBe(4)
        ->and($workflow['sampler_select']['inputs']['sampler_name'])->toBe('gradient_estimation')
        ->and($workflow['ideogram_scheduler']['inputs']['steps'])->toBe(16)
        ->and($workflow['random_noise']['inputs']['noise_seed'])->toBe(456)
        ->and($workflow['model_loader']['inputs']['unet_name'])->toBe('ideogram4_primary.safetensors')
        ->and($workflow['negative_model_loader']['inputs']['unet_name'])->toBe('ideogram4_unconditional.safetensors')
        ->and($workflow['clip_loader']['inputs']['clip_name'])->toBe('qwen.gguf')
        ->and($workflow['vae_loader']['inputs']['vae_name'])->toBe('flux2-vae.safetensors')
        ->and($workflow['lora_loader']['inputs']['lora_1'])->toBe([
            'on' => true,
            'lora' => 'primary-lora.safetensors',
            'strength' => 0.8,
        ])
        ->and($workflow['negative_model_lora_loader']['inputs']['lora_1'])->toBe([
            'on' => true,
            'lora' => 'negative-lora.safetensors',
            'strength' => 0.5,
        ]);
});

it('updates krea 2 workflow inputs', function () {
    $workflow = (new Krea2Text2ImagePipeline)
        ->setPositivePrompt('Tactile textile study')
        ->setCFG(1.5)
        ->setSampler('euler')
        ->setScheduler('normal')
        ->setSteps(10)
        ->setSeed(789)
        ->setOutputImageSize(720, 1280)
        ->setModel('krea2.gguf')
        ->setClip('krea-clip.safetensors')
        ->setVAE('krea-vae.safetensors')
        ->setLora('krea-style.safetensors', 1.1)
        ->getWorkflow();

    expect($workflow['text_encode_positive']['inputs']['text'])->toBe('Tactile textile study')
        ->and($workflow['ksampler']['inputs']['cfg'])->toBe(1.5)
        ->and($workflow['ksampler']['inputs']['sampler_name'])->toBe('euler')
        ->and($workflow['ksampler']['inputs']['scheduler'])->toBe('normal')
        ->and($workflow['ksampler']['inputs']['steps'])->toBe(10)
        ->and($workflow['ksampler']['inputs']['seed'])->toBe(789)
        ->and($workflow['empty_latent_image']['inputs']['width'])->toBe(720)
        ->and($workflow['empty_latent_image']['inputs']['height'])->toBe(1280)
        ->and($workflow['unet_loader']['inputs']['unet_name'])->toBe('krea2.gguf')
        ->and($workflow['clip_loader']['inputs']['clip_name'])->toBe('krea-clip.safetensors')
        ->and($workflow['vae_loader']['inputs']['vae_name'])->toBe('krea-vae.safetensors')
        ->and($workflow['lora_loader']['inputs']['lora_1'])->toBe([
            'on' => true,
            'lora' => 'krea-style.safetensors',
            'strength' => 1.1,
        ]);
});

it('updates z image turbo workflow inputs', function () {
    $workflow = (new ZImageTurboText2ImagePipeline)
        ->setPositivePrompt('A studio product render')
        ->setNegativePrompt('blur, haze')
        ->setCFG(1.25)
        ->setSampler('euler_ancestral')
        ->setScheduler('simple')
        ->setSteps(8)
        ->setSeed(321)
        ->setOutputImageSize(896, 896)
        ->setModel('z-image-turbo.gguf')
        ->setClip('qwen.gguf')
        ->setVAE('z-image-vae.safetensors')
        ->getWorkflow();

    expect($workflow['text_encode_positive']['inputs']['text'])->toBe('A studio product render')
        ->and($workflow['text_encode_negative']['inputs']['text'])->toBe('blur, haze')
        ->and($workflow['ksampler']['inputs']['cfg'])->toBe(1.25)
        ->and($workflow['ksampler']['inputs']['sampler_name'])->toBe('euler_ancestral')
        ->and($workflow['ksampler']['inputs']['scheduler'])->toBe('simple')
        ->and($workflow['ksampler']['inputs']['steps'])->toBe(8)
        ->and($workflow['ksampler']['inputs']['seed'])->toBe(321)
        ->and($workflow['empty_latent_image']['inputs']['width'])->toBe(896)
        ->and($workflow['empty_latent_image']['inputs']['height'])->toBe(896)
        ->and($workflow['unet_loader']['inputs']['unet_name'])->toBe('z-image-turbo.gguf')
        ->and($workflow['clip_loader']['inputs']['clip_name'])->toBe('qwen.gguf')
        ->and($workflow['vae_loader']['inputs']['vae_name'])->toBe('z-image-vae.safetensors');
});

it('sets any matching node input candidate', function () {
    $pipeline = new class extends BaseSimpleText2ImagePipeline
    {
        public function __construct()
        {
            $this->workflow = [
                'primary_prompt' => [
                    'inputs' => [
                        'text' => '',
                    ],
                ],
                'fallback_prompt' => [
                    'inputs' => [
                        'value' => '',
                    ],
                ],
            ];
        }

        public function setAny(array $node_inputs, mixed $value): self
        {
            $this->setAnyNodeInput($node_inputs, $value);

            return $this;
        }
    };

    $workflow = $pipeline
        ->setAny([
            ['node_id' => 'missing_prompt', 'property' => 'text'],
            ['node_id' => 'primary_prompt', 'property' => 'text'],
            ['node_id' => 'fallback_prompt', 'property' => 'value'],
        ], 'A forest clearing')
        ->getWorkflow();

    expect($workflow['primary_prompt']['inputs']['text'])->toBe('A forest clearing')
        ->and($workflow['fallback_prompt']['inputs']['value'])->toBe('A forest clearing');
});

it('sets node inputs addressed by string node ids', function () {
    $pipeline = new class extends BaseSimpleText2ImagePipeline
    {
        public function __construct()
        {
            $this->workflow = [
                'custom-node-id' => [
                    'inputs' => [
                        'text' => '',
                    ],
                ],
            ];
        }

        public function setAny(array $node_inputs, mixed $value): self
        {
            $this->setAnyNodeInput($node_inputs, $value);

            return $this;
        }
    };

    $workflow = $pipeline
        ->setAny([
            ['node_id' => 'custom-node-id', 'property' => 'text'],
        ], 'String node id prompt')
        ->getWorkflow();

    expect($workflow['custom-node-id']['inputs']['text'])->toBe('String node id prompt');
});

it('throws when none of the node input candidates exist', function () {
    $pipeline = new class extends BaseSimpleText2ImagePipeline
    {
        public function __construct()
        {
            $this->workflow = [
                'prompt' => [
                    'inputs' => [
                        'text' => '',
                    ],
                ],
            ];
        }

        public function setAny(array $node_inputs, mixed $value): self
        {
            $this->setAnyNodeInput($node_inputs, $value);

            return $this;
        }
    };

    $pipeline->setAny([
        ['node_id' => 'missing_prompt', 'property' => 'text'],
        ['node_id' => 'prompt', 'property' => 'missing_property'],
    ], 'A forest clearing');
})->throws(InvalidArgumentException::class, 'None of the provided node inputs were found in the workflow.');
