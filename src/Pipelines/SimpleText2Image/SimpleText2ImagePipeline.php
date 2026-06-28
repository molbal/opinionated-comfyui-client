<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

use JsonException;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\CanSetCheckpoint;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\CanSetOutputImageSize;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasCFG;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasNegativePrompt;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasPositivePrompt;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasSampler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasScheduler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasSeed;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasSteps;
use RuntimeException;

class SimpleText2ImagePipeline extends BaseSimpleText2ImagePipeline
{
    use CanSetCheckpoint;
    use CanSetOutputImageSize;
    use HasCFG;
    use HasNegativePrompt;
    use HasPositivePrompt;
    use HasSampler;
    use HasScheduler;
    use HasSeed;
    use HasSteps;

    public function __construct(?array $workflow = null)
    {
        $this->workflow = $workflow ?? $this->loadDefaultWorkflow();
    }

    /**
     * @throws JsonException
     */
    private function loadDefaultWorkflow(): array
    {
        $workflowPath = __DIR__.'/../../../resources/workflows/sdxl-t2i.json';
        $contents = file_get_contents($workflowPath);

        if ($contents === false) {
            throw new RuntimeException("Unable to read default workflow at {$workflowPath}.");
        }

        $workflow = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($workflow) || ! isset($workflow['nodes']) || ! is_array($workflow['nodes'])) {
            throw new RuntimeException('Default workflow must define a nodes array.');
        }

        return $workflow;
    }
}
