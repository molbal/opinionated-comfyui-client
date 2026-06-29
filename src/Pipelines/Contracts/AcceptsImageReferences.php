<?php

namespace Molbal\ComfyClient\Pipelines\Contracts;

interface AcceptsImageReferences
{
    public function getInputImageCount(): int;

    public function setInputImageCount(int $count): static;

    public function setInputImageUrl(string $url, int $slot = 1): static;

    /**
     * @param  array<int, string>  $urls
     */
    public function setInputImageUrls(array $urls): static;
}
