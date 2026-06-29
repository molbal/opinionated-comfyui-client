<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

abstract class BaseFlux2KleinText2ImagePipeline extends SimpleText2ImagePipeline
{
    protected function requiredWorkflowNodes(): array
    {
        return [
            'vae_loader',
            'unet_loader',
            'clip_loader',
            'sampler_select',
            'random_noise',
            'cfg_guider',
            'flux2_scheduler',
            'text_encode_positive',
            'empty_latent_image',
            'lora_loader',
        ];
    }

    protected function positivePromptInputs(): array
    {
        return [
            $this->nodeInput('text_encode_positive', 'text'),
        ];
    }

    protected function negativePromptInputs(): array
    {
        return [];
    }

    protected function cfgInputs(): array
    {
        return [
            $this->nodeInput('cfg_guider', 'cfg'),
        ];
    }

    protected function samplerInputs(): array
    {
        return [
            $this->nodeInput('sampler_select', 'sampler_name'),
        ];
    }

    protected function schedulerInputs(): array
    {
        return [];
    }

    protected function stepsInputs(): array
    {
        return [
            $this->nodeInput('flux2_scheduler', 'steps'),
        ];
    }

    protected function seedInputs(): array
    {
        return [
            $this->nodeInput('random_noise', 'noise_seed'),
        ];
    }

    protected function widthInputs(): array
    {
        return [
            $this->nodeInput('flux2_scheduler', 'width'),
            $this->nodeInput('empty_latent_image', 'width'),
        ];
    }

    protected function heightInputs(): array
    {
        return [
            $this->nodeInput('flux2_scheduler', 'height'),
            $this->nodeInput('empty_latent_image', 'height'),
        ];
    }

    protected function modelInputs(): array
    {
        return [
            $this->nodeInput('unet_loader', 'unet_name'),
        ];
    }

    protected function clipInputs(): array
    {
        return [
            $this->nodeInput('clip_loader', 'clip_name'),
        ];
    }

    protected function vaeInputs(): array
    {
        return [
            $this->nodeInput('vae_loader', 'vae_name'),
        ];
    }

    protected function loraLoaderNodeIds(): array
    {
        return ['lora_loader'];
    }
}
