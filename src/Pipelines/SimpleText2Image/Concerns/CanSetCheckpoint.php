<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait CanSetCheckpoint
{
    public function setCheckpoint(string $filename): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setNodeInput('load_checkpoint', 'ckpt_name', $filename);

        return $this;
    }
}
