<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasSteps
{
    public function setSteps(int $steps = 30): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setNodeInput('ksampler', 'steps', $steps);

        return $this;
    }
}
