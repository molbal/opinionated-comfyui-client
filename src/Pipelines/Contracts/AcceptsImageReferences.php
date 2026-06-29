<?php

namespace Molbal\ComfyClient\Pipelines\Contracts;

interface AcceptsImageReferences
{
    public function setInputImageUrl(string $url, int $slot = 1): static;

    /**
     * @param  array<int, string>  $urls
     */
    public function setInputImageUrls(array $urls): static;
}
