<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\CanSetCheckpoint;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\CanSetModelResources;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\CanSetOutputImageSize;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasCFG;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasNegativePrompt;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasPositivePrompt;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasSampler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasScheduler;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasSeed;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\Concerns\HasSteps;

class SimpleText2ImagePipeline extends BaseSimpleText2ImagePipeline
{
    use CanSetCheckpoint;
    use CanSetModelResources;
    use CanSetOutputImageSize;
    use HasCFG;
    use HasNegativePrompt;
    use HasPositivePrompt;
    use HasSampler;
    use HasScheduler;
    use HasSeed;
    use HasSteps;
}
