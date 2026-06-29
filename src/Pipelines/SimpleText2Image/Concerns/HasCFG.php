<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasCFG
{
    public function setCFG(float|int $cfg = 6): static
    {
        if ($cfg < 0) {
            throw new \InvalidArgumentException('CFG must be greater than or equal to 0.');
        }

        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->cfgInputs(), $cfg);

        return $this;
    }
}
