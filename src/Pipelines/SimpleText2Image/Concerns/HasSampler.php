<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Enums\Sampler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasSampler
{
    public function setSampler(Sampler|string $sampler = Sampler::EULER_ANCESTRAL): static
    {
        if ($sampler instanceof Sampler) {
            $sampler = $sampler->value;
        }
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setNodeInput('ksampler', 'sampler_name', $sampler);

        return $this;
    }
}
