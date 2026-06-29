<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasNegativePrompt
{
    public function setNegativePrompt(string $prompt): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->negativePromptInputs(), $prompt);

        return $this;
    }
}
