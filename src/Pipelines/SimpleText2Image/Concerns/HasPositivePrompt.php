<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasPositivePrompt
{
    public function setPositivePrompt(string $prompt): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setNodeInput('prompt_positive', 'value', $prompt);

        return $this;
    }
}
