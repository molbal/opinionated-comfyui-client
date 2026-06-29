<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

class Krea2Text2ImagePipeline extends SimpleText2ImagePipeline
{
    protected function workflowFilename(): string
    {
        return 'krea2-t2i.json';
    }

    protected function requiredWorkflowNodes(): array
    {
        return [
            'text_encode_positive',
            'empty_latent_image',
            'vae_loader',
            'ksampler',
            'unet_loader',
            'lora_loader',
            'clip_loader',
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
            $this->nodeInput('ksampler', 'cfg'),
        ];
    }

    protected function samplerInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'sampler_name'),
        ];
    }

    protected function schedulerInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'scheduler'),
        ];
    }

    protected function stepsInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'steps'),
        ];
    }

    protected function seedInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'seed'),
        ];
    }

    protected function widthInputs(): array
    {
        return [
            $this->nodeInput('empty_latent_image', 'width'),
        ];
    }

    protected function heightInputs(): array
    {
        return [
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
