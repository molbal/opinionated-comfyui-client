<?php

namespace Molbal\ComfyClient\Pipelines\SimpleImage2Image;

use InvalidArgumentException;
use Molbal\ComfyClient\Pipelines\Contracts\AcceptsImageReferences;
use Molbal\ComfyClient\Pipelines\SimpleImage2Image\Concerns\HasInputImages;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseFlux2KleinText2ImagePipeline;

abstract class BaseSimpleImage2ImagePipeline extends BaseFlux2KleinText2ImagePipeline implements AcceptsImageReferences
{
    use HasInputImages;

    protected ?int $inputImageCount = null;

    public function getWorkflow(): array
    {
        $workflow = parent::getWorkflow();

        if ($this->inputImageCount === null) {
            return $workflow;
        }

        return $this->workflowWithActiveReferenceImages($workflow, $this->inputImageCount);
    }

    public function getInputImageCount(): int
    {
        return $this->inputImageCount ?? 0;
    }

    public function getReferenceImageCount(): int
    {
        return $this->getInputImageCount();
    }

    public function setInputImageCount(int $count): static
    {
        if ($count < 1) {
            throw new InvalidArgumentException('At least one input image URL is required.');
        }

        if ($count > $this->maxInputImageCount()) {
            throw new InvalidArgumentException("Input image count cannot be greater than {$this->maxInputImageCount()}.");
        }

        $this->inputImageCount = $count;

        return $this;
    }

    public function setReferenceImageCount(int $count): static
    {
        return $this->setInputImageCount($count);
    }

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
     * Image-to-image workflows derive size from the first input image by default.
     * Setting explicit dimensions replaces those links with literal width values.
     *
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function widthInputs(): array
    {
        return [
            $this->nodeInput('flux2_scheduler', 'width'),
            $this->nodeInput('empty_latent_image', 'width'),
        ];
    }

    /**
     * Image-to-image workflows derive size from the first input image by default.
     * Setting explicit dimensions replaces those links with literal height values.
     *
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function heightInputs(): array
    {
        return [
            $this->nodeInput('flux2_scheduler', 'height'),
            $this->nodeInput('empty_latent_image', 'height'),
        ];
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

    protected function activateInputImageSlot(int $slot): void
    {
        $this->setInputImageCount(max($this->getInputImageCount(), $slot));
    }

    protected function maxInputImageCount(): int
    {
        return count($this->inputImageInputs());
    }

    /**
     * @param  array<string, mixed>  $workflow
     * @return array<string, mixed>
     */
    protected function workflowWithActiveReferenceImages(array $workflow, int $count): array
    {
        $workflow['cfg_guider']['inputs']['positive'] = ["reference_latent_{$count}", 0];

        for ($slot = 1; $slot <= $count; $slot++) {
            $workflow["reference_latent_{$slot}"]['inputs']['conditioning'] = $slot === 1
                ? ['text_encode_positive', 0]
                : ['reference_latent_'.($slot - 1), 0];
        }

        for ($slot = $count + 1; $slot <= $this->maxInputImageCount(); $slot++) {
            unset(
                $workflow["reference_latent_{$slot}"],
                $workflow["reference_vae_encode_{$slot}"],
                $workflow["reference_image_{$slot}"],
            );
        }

        return $workflow;
    }
}
