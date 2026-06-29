<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

class Flux2Klein9BText2ImagePipeline extends BaseFlux2KleinText2ImagePipeline
{
    protected function workflowFilename(): string
    {
        return 'flux2klein_9b_d-t2i.json';
    }
}
