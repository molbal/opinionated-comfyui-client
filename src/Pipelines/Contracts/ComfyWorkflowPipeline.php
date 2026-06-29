<?php

namespace Molbal\ComfyClient\Pipelines\Contracts;

interface ComfyWorkflowPipeline
{
    /**
     * @return array<string, mixed>
     */
    public function getWorkflow(): array;
}
