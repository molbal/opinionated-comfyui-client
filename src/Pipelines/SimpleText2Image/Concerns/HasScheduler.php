<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns;

use Molbal\ComfyClient\Enums\Scheduler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

trait HasScheduler
{
    public function setScheduler(string|Scheduler $scheduler = Scheduler::NORMAL): static
    {
        if ($scheduler instanceof Scheduler) {
            $scheduler = $scheduler->value;
        }

        /** @var $this BaseSimpleText2ImagePipeline */
        $this->setAnyNodeInput($this->schedulerInputs(), $scheduler);

        return $this;
    }
}
