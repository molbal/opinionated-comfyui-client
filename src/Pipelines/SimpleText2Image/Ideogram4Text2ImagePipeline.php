<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

class Ideogram4Text2ImagePipeline extends SimpleText2ImagePipeline
{
    protected function workflowFilename(): string
    {
        return 'ideogram_4-t2i.json';
    }

    protected function requiredWorkflowNodes(): array
    {
        return [
            'ideogram_scheduler',
            'sampler_select',
            'cfg_override',
            'random_noise',
            'dual_model_guider',
            'vae_loader',
            'prompt_positive',
            'clip_loader',
            'model_loader',
            'negative_model_loader',
            'lora_loader',
            'negative_model_lora_loader',
        ];
    }

    protected function positivePromptInputs(): array
    {
        return [
            $this->nodeInput('prompt_positive', 'value'),
        ];
    }

    protected function negativePromptInputs(): array
    {
        return [];
    }

    protected function cfgInputs(): array
    {
        return [
            $this->nodeInput('cfg_override', 'cfg'),
            $this->nodeInput('dual_model_guider', 'cfg'),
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
            $this->nodeInput('ideogram_scheduler', 'steps'),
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
        return [];
    }

    protected function heightInputs(): array
    {
        return [];
    }

    protected function modelInputs(): array
    {
        return [
            $this->nodeInput('model_loader', 'unet_name'),
        ];
    }

    protected function negativeModelInputs(): array
    {
        return [
            $this->nodeInput('negative_model_loader', 'unet_name'),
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

    protected function negativeModelLoraLoaderNodeIds(): array
    {
        return ['negative_model_lora_loader'];
    }
}
