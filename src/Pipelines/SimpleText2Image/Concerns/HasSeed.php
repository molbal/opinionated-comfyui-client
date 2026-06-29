<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasSeed
{
    public function setSeed(int $seed = 80085): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->seedInputs(), $seed);

        return $this;
    }
}
