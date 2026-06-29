<?php

namespace Molbal\ComfyClient\Pipelines\SimpleImage2Image;

class Flux2Klein9BImage2ImagePipeline extends BaseSimpleImage2ImagePipeline
{
    protected function workflowFilename(): string
    {
        return 'flux2klein_9b_d_i2i.json';
    }
}
