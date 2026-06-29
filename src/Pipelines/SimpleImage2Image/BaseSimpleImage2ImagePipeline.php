<?php

namespace Molbal\ComfyClient\Pipelines\SimpleImage2Image;

use Molbal\ComfyClient\Pipelines\Contracts\AcceptsImageReferences;
use Molbal\ComfyClient\Pipelines\SimpleImage2Image\Concerns\HasInputImages;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseFlux2KleinText2ImagePipeline;

abstract class BaseSimpleImage2ImagePipeline extends BaseFlux2KleinText2ImagePipeline implements AcceptsImageReferences
{
    use HasInputImages;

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
            'lora_loader',
            'reference_image_size',
            'reference_image_1',
            'reference_image_2',
            'reference_image_3',
            'reference_image_4',
            'reference_image_5',
            'reference_vae_encode_1',
            'reference_vae_encode_2',
            'reference_vae_encode_3',
            'reference_vae_encode_4',
            'reference_vae_encode_5',
            'reference_latent_1',
            'reference_latent_2',
            'reference_latent_3',
            'reference_latent_4',
            'reference_latent_5',
        ];
    }

    /**
     * Image-to-image workflows derive size from the first input image.
     *
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function widthInputs(): array
    {
        return [];
    }

    /**
     * Image-to-image workflows derive size from the first input image.
     *
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function heightInputs(): array
    {
        return [];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function inputImageInputs(): array
    {
        return [
            1 => $this->nodeInput('reference_image_1', 'url'),
            2 => $this->nodeInput('reference_image_2', 'url'),
            3 => $this->nodeInput('reference_image_3', 'url'),
            4 => $this->nodeInput('reference_image_4', 'url'),
            5 => $this->nodeInput('reference_image_5', 'url'),
        ];
    }
}
