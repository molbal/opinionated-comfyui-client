<?php

use Molbal\ComfyClient\Enums\Sampler;
use Molbal\ComfyClient\Enums\Scheduler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\SimpleText2ImagePipeline;

it('loads the bundled workflow with nodes keyed for setters', function () {
    $workflow = (new SimpleText2ImagePipeline)->getWorkflow();

    expect($workflow)
        ->toHaveKey('nodes')
        ->and($workflow['nodes'])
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

    expect($workflow['nodes']['prompt_positive']['inputs']['value'])->toBe('A beautiful sunset')
        ->and($workflow['nodes']['prompt_negative']['inputs']['value'])->toBe('blurry, low quality')
        ->and($workflow['nodes']['ksampler']['inputs']['sampler_name'])->toBe('dpmpp_2m')
        ->and($workflow['nodes']['ksampler']['inputs']['scheduler'])->toBe('karras')
        ->and($workflow['nodes']['ksampler']['inputs']['steps'])->toBe(20)
        ->and($workflow['nodes']['ksampler']['inputs']['seed'])->toBe(123456)
        ->and($workflow['nodes']['ksampler']['inputs']['cfg'])->toBe(7.5)
        ->and($workflow['nodes']['load_checkpoint']['inputs']['ckpt_name'])->toBe('model.safetensors')
        ->and($workflow['nodes']['empty_latent_image']['inputs']['width'])->toBe(1024)
        ->and($workflow['nodes']['empty_latent_image']['inputs']['height'])->toBe(768);
});
