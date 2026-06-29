<?php

namespace Molbal\ComfyClient\Pipelines\SimpleImage2Image;

class Flux2Klein4BImage2ImagePipeline extends BaseSimpleImage2ImagePipeline
{
    protected function workflowFilename(): string
    {
        return 'flux2klein_4b_d_i2i.json';
    }
}
