<?php

namespace Molbal\ComfyClient\Pipelines\SimpleImage2Image\Concerns;

use InvalidArgumentException;
use Molbal\ComfyClient\Pipelines\SimpleImage2Image\BaseSimpleImage2ImagePipeline;

trait HasInputImages
{
    public function setInputImageUrl(string $url, int $slot = 1): static
    {
        $this->validateInputImageUrl($url);

        /** @var $this BaseSimpleImage2ImagePipeline */
        $imageInputs = $this->inputImageInputs();

        if (! array_key_exists($slot, $imageInputs)) {
            throw new InvalidArgumentException("Input image slot {$slot} is not available in this workflow.");
        }

        $this->setAnyNodeInput([$imageInputs[$slot]], $url);

        return $this;
    }

    public function setReferenceImageUrl(string $url, int $slot = 1): static
    {
        return $this->setInputImageUrl($url, $slot);
    }

    /**
     * @param  array<int, string>  $urls
     */
    public function setInputImageUrls(array $urls): static
    {
        if (count($urls) > count($this->inputImageInputs())) {
            throw new InvalidArgumentException('Too many input image URLs provided for this workflow.');
        }

        if (array_is_list($urls)) {
            foreach ($urls as $index => $url) {
                $this->setInputImageUrl($url, $index + 1);
            }

            return $this;
        }

        foreach ($urls as $slot => $url) {
            $this->setInputImageUrl($url, (int) $slot);
        }

        return $this;
    }

    /**
     * @param  array<int, string>  $urls
     */
    public function setReferenceImageUrls(array $urls): static
    {
        return $this->setInputImageUrls($urls);
    }

    private function validateInputImageUrl(string $url): void
    {
        $parts = parse_url($url);

        if (
            ! is_array($parts)
            || ! isset($parts['scheme'], $parts['host'])
            || ! in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException('Input image URL must be an absolute HTTP or HTTPS URL.');
        }
    }
}
