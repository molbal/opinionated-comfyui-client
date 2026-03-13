<?php

namespace Molbal\ComfyClient\Pipelines\SimpleText2Image;

use InvalidArgumentException;

class BaseSimpleText2ImagePipeline implements SimpleText2ImagePipeline
{
    protected array $workflow = [];

    public function getWorkflow(): array
    {
        return $this->workflow;
    }

    protected function setNodeInput(string $node_id, string $property, mixed $value): self
    {
        if ( ! isset($this->workflow['nodes'][$node_id])) {
            throw new InvalidArgumentException("Node with id {$node_id} not found.");
        }

        if ( ! isset($this->workflow['nodes'][$node_id]['inputs'][$property])) {
            throw new InvalidArgumentException("Property {$property} not found on node with id {$node_id}.");
        }

        $this->workflow['nodes'][$node_id]['inputs'][$property] = $value;

        return $this;
    }

    protected function nodeHasInput(string $node_id, string $input_name): bool
    {
        if ( ! isset($this->workflow['nodes'][$node_id])) {
            throw new InvalidArgumentException("Node with id {$node_id} not found.");
        }

        return isset($this->workflow['nodes'][$node_id]['inputs'][$input_name]);
    }
}
