<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasNegativePrompt
{
    public function setPositivePrompt(string $prompt): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setNodeInput('prompt_negative', 'value', $prompt);

        return $this;
    }
}
