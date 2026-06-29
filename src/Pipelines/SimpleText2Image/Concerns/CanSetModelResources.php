<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait CanSetModelResources
{
    public function setModel(string $filename): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->modelInputs(), $filename);

        return $this;
    }

    public function setNegativeModel(string $filename): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->negativeModelInputs(), $filename);

        return $this;
    }

    public function setClip(string $filename): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->clipInputs(), $filename);

        return $this;
    }

    public function setVAE(string $filename): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->vaeInputs(), $filename);

        return $this;
    }

    public function setLora(string $filename, float|int $strength = 1, int $slot = 1, bool $on = true): static
    {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyLoraInput($this->loraLoaderNodeIds(), $filename, $strength, $slot, $on);

        return $this;
    }

    public function setNegativeModelLora(
        string $filename,
        float|int $strength = 1,
        int $slot = 1,
        bool $on = true,
    ): static {
        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyLoraInput($this->negativeModelLoraLoaderNodeIds(), $filename, $strength, $slot, $on);

        return $this;
    }
}
