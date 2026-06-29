<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

use InvalidArgumentException;
use JsonException;
use Molbal\ComfyClient\Pipelines\Contracts\ComfyWorkflowPipeline;
use RuntimeException;

class BaseSimpleText2ImagePipeline implements ComfyWorkflowPipeline
{
    protected array $workflow = [];

    public function __construct(?array $workflow = null)
    {
        $this->workflow = $workflow ?? $this->loadWorkflow($this->workflowFilename());

        $this->ensureRequiredWorkflowNodesExist();
    }

    public function getWorkflow(): array
    {
        return $this->workflow;
    }

    protected function setNodeInput(string $node_id, string $property, mixed $value): self
    {
        $nodeKey = $this->nodeKey($node_id);

        if ($nodeKey === null) {
            throw new InvalidArgumentException("Node with id {$node_id} not found.");
        }

        if (! isset($this->workflow[$nodeKey]['inputs'][$property])) {
            throw new InvalidArgumentException("Property {$property} not found on node with id {$node_id}.");
        }

        $this->workflow[$nodeKey]['inputs'][$property] = $value;

        return $this;
    }

    /**
     * @param  array<int, array{node_id: string, property: string}>  $node_inputs
     */
    protected function setAnyNodeInput(array $node_inputs, mixed $value): self
    {
        $hasMatch = false;

        foreach ($node_inputs as $node_input) {
            $nodeId = $node_input['node_id'];
            $property = $node_input['property'];
            $nodeKey = $this->nodeKey($nodeId);

            if ($nodeKey === null || ! isset($this->workflow[$nodeKey]['inputs'][$property])) {
                continue;
            }

            $this->workflow[$nodeKey]['inputs'][$property] = $value;
            $hasMatch = true;
        }

        if (! $hasMatch) {
            throw new InvalidArgumentException('None of the provided node inputs were found in the workflow.');
        }

        return $this;
    }

    /**
     * @param  array<int, string>  $node_ids
     */
    protected function setAnyLoraInput(
        array $node_ids,
        string $filename,
        float|int $strength = 1,
        int $slot = 1,
        bool $on = true,
    ): self {
        if ($slot < 1) {
            throw new InvalidArgumentException('LoRA slot must be greater than or equal to 1.');
        }

        $hasMatch = false;
        $inputName = "lora_{$slot}";

        foreach ($node_ids as $node_id) {
            $nodeKey = $this->nodeKey($node_id);

            if ($nodeKey === null || ! isset($this->workflow[$nodeKey]['inputs'])) {
                continue;
            }

            $this->workflow[$nodeKey]['inputs'][$inputName] = [
                'on' => $on,
                'lora' => $filename,
                'strength' => $strength,
            ];

            $hasMatch = true;
        }

        if (! $hasMatch) {
            throw new InvalidArgumentException('None of the provided LoRA loader nodes were found in the workflow.');
        }

        return $this;
    }

    protected function nodeHasInput(string $node_id, string $input_name): bool
    {
        $nodeKey = $this->nodeKey($node_id);

        if ($nodeKey === null) {
            throw new InvalidArgumentException("Node with id {$node_id} not found.");
        }

        return isset($this->workflow[$nodeKey]['inputs'][$input_name]);
    }

    protected function workflowFilename(): string
    {
        return 'sdxl-t2i.json';
    }

    /**
     * @return array<int, string>
     */
    protected function requiredWorkflowNodes(): array
    {
        return ['ksampler', 'prompt_positive'];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function positivePromptInputs(): array
    {
        return [
            $this->nodeInput('prompt_positive', 'value'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function negativePromptInputs(): array
    {
        return [
            $this->nodeInput('prompt_negative', 'value'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function cfgInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'cfg'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function samplerInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'sampler_name'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function schedulerInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'scheduler'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function stepsInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'steps'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function seedInputs(): array
    {
        return [
            $this->nodeInput('ksampler', 'seed'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function widthInputs(): array
    {
        return [
            $this->nodeInput('empty_latent_image', 'width'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function heightInputs(): array
    {
        return [
            $this->nodeInput('empty_latent_image', 'height'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function checkpointInputs(): array
    {
        return [
            $this->nodeInput('load_checkpoint', 'ckpt_name'),
        ];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function modelInputs(): array
    {
        return $this->checkpointInputs();
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function negativeModelInputs(): array
    {
        return [];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function clipInputs(): array
    {
        return [];
    }

    /**
     * @return array<int, array{node_id: string, property: string}>
     */
    protected function vaeInputs(): array
    {
        return [];
    }

    /**
     * @return array<int, string>
     */
    protected function loraLoaderNodeIds(): array
    {
        return ['lora_loader'];
    }

    /**
     * @return array<int, string>
     */
    protected function negativeModelLoraLoaderNodeIds(): array
    {
        return [];
    }

    /**
     * @return array{node_id: string, property: string}
     */
    protected function nodeInput(string $node_id, string $property): array
    {
        return [
            'node_id' => $node_id,
            'property' => $property,
        ];
    }

    /**
     * @throws JsonException
     */
    private function loadWorkflow(string $filename): array
    {
        $workflowPath = __DIR__."/../../../resources/workflows/{$filename}";
        $contents = file_get_contents($workflowPath);

        if ($contents === false) {
            throw new RuntimeException("Unable to read workflow at {$workflowPath}.");
        }

        $workflow = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($workflow)) {
            throw new RuntimeException("Workflow {$filename} must decode to an array.");
        }

        return $workflow;
    }

    private function ensureRequiredWorkflowNodesExist(): void
    {
        foreach ($this->requiredWorkflowNodes() as $node_id) {
            if ($this->nodeKey($node_id) === null) {
                throw new RuntimeException("Required workflow node {$node_id} not found.");
            }
        }
    }

    private function nodeKey(string $node_id): ?string
    {
        if (array_key_exists($node_id, $this->workflow)) {
            return $node_id;
        }

        return null;
    }
}
