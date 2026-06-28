<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait CanSetOutputImageSize
{
    public function setOutputImageSize(int $width = 1024, int $height = 1024): static
    {
        if ($width <= 0 || $height <= 0) {
            throw new \InvalidArgumentException('Width and height must be greater than 0.');
        }

        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setNodeInput('empty_latent_image', 'width', $width);
        $this->setNodeInput('empty_latent_image', 'height', $height);

        return $this;
    }
}
