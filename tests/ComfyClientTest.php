<?php

use Illuminate\Support\Str;
use Molbal\ComfyClient\ComfyClient;
use Molbal\ComfyClient\Exceptions\ComfyApiError;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;

class FakeComfyHttpClient extends ComfyClient
{
    public array $jsonRequests = [];

    public array $jsonResponses = [];

    public array $bytesRequests = [];

    public array $bytesResponses = [];

    public array $multipartRequests = [];

    public array $multipartResponses = [];

    public array $httpRequests = [];

    public array $httpResponses = [];

    public ?array $queuePromptAndWaitResult = null;

    public function queuePromptAndWait(array|BaseSimpleText2ImagePipeline $prompt): array
    {
        if ($this->queuePromptAndWaitResult !== null) {
            return $this->queuePromptAndWaitResult;
        }

        return parent::queuePromptAndWait($prompt);
    }

    public function exposeHttpUrl(string $path, array $query = []): string
    {
        return $this->buildHttpUrl($path, $query);
    }

    public function exposeWebSocketUrl(string $clientId): string
    {
        return $this->buildWebSocketUrl($clientId);
    }

    public function exposeMultipartBody(array $fields, array $files): array
    {
        return $this->buildMultipartBody($fields, $files);
    }

    protected function requestJson(string $method, string $path, array $query = [], ?array $payload = null): array
    {
        $this->jsonRequests[] = compact('method', 'path', 'query', 'payload');

        return array_shift($this->jsonResponses) ?? [];
    }

    protected function requestBytes(string $method, string $path, array $query = []): string
    {
        $this->bytesRequests[] = compact('method', 'path', 'query');

        return array_shift($this->bytesResponses) ?? '';
    }

    protected function requestMultipartJson(
        string $method,
        string $path,
        array $query = [],
        array $fields = [],
        array $files = [],
    ): array {
        $this->multipartRequests[] = compact('method', 'path', 'query', 'fields', 'files');

        return array_shift($this->multipartResponses) ?? [];
    }

    protected function sendHttpRequest(string $method, string $path, array $query = [], array $options = []): array
    {
        $this->httpRequests[] = compact('method', 'path', 'query', 'options');

        return array_shift($this->httpResponses) ?: [
            'status' => 200,
            'reason' => 'OK',
            'body' => '',
        ];
    }
}

it('can be instantiated with default config', function () {
    config(['opinionated-comfyui-client.server_address' => 'localhost:8188']);
    config(['opinionated-comfyui-client.client_id' => 'test-client-id']);

    $client = new ComfyClient;

    expect($client->getServerAddress())->toBe('localhost:8188');
    expect($client->getClientId())->toBe('test-client-id');
});

it('can override config in constructor', function () {
    $client = new ComfyClient('192.168.1.100:8188', 'custom-id');

    expect($client->getServerAddress())->toBe('192.168.1.100:8188');
    expect($client->getClientId())->toBe('custom-id');
});

it('generates a uuid if no client id is provided', function () {
    config(['opinionated-comfyui-client.client_id' => null]);

    $client = new ComfyClient;

    expect(Str::isUuid($client->getClientId()))->toBeTrue();
});

it('is registered as a singleton in the service provider', function () {
    $client1 = app(ComfyClient::class);
    $client2 = app(ComfyClient::class);

    expect($client1)->toBeInstanceOf(ComfyClient::class);
    expect($client1)->toBe($client2);
});

it('queues a prompt with the expected ComfyUI payload', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->jsonResponses[] = ['prompt_id' => 'prompt-123'];

    $result = $client->queuePrompt([
        'ksampler' => [
            'inputs' => [
                'steps' => 8,
            ],
        ],
    ], 'client-123');

    expect($result)->toBe(['prompt_id' => 'prompt-123'])
        ->and($client->jsonRequests[0])->toMatchArray([
            'method' => 'POST',
            'path' => '/prompt',
            'query' => [],
            'payload' => [
                'prompt' => [
                    'ksampler' => [
                        'inputs' => [
                            'steps' => 8,
                        ],
                    ],
                ],
                'client_id' => 'client-123',
            ],
        ]);
});

it('reports queue position before a prompt', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->jsonResponses[] = [
        'queue_running' => [
            [12, 'running-prompt'],
        ],
        'queue_pending' => [
            [13, 'first-prompt'],
            [14, 'target-prompt'],
        ],
    ];

    expect($client->getQueueSizeBefore('target-prompt'))->toBe(2);

    $client->jsonResponses[] = [
        'queue_running' => [
            [12, 'running-prompt'],
        ],
        'queue_pending' => [],
    ];

    expect($client->getQueueSizeBefore('running-prompt'))->toBe(0);
});

it('throws when a prompt is not found in the queue', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->jsonResponses[] = [
        'queue_running' => [],
        'queue_pending' => [],
    ];

    $client->getQueueSizeBefore('missing-prompt');
})->throws(ComfyApiError::class, 'Prompt missing-prompt is not in the queue.');

it('retrieves image bytes with ComfyUI view parameters', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->bytesResponses[] = 'png-bytes';

    expect($client->getImage('image.png', 'sub', 'output'))->toBe('png-bytes')
        ->and($client->bytesRequests[0])->toMatchArray([
            'method' => 'GET',
            'path' => '/view',
            'query' => [
                'filename' => 'image.png',
                'subfolder' => 'sub',
                'type' => 'output',
            ],
        ]);
});

it('returns websocket images directly when the workflow sends binary image data', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->queuePromptAndWaitResult = ['prompt-123', ['first-bytes', 'second-bytes']];

    $result = $client->queueAndWaitImages([
        'save_image_websocket' => [
            '_meta' => [
                'title' => 'Save Image (WebSocket)',
            ],
            'inputs' => [],
        ],
    ], 'Save Image (WebSocket)');

    expect($result)->toBe([
        '0' => 'first-bytes',
        '1' => 'second-bytes',
    ]);
});

it('falls back to history outputs when websocket binary images are not present', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->queuePromptAndWaitResult = ['prompt-123', []];
    $client->jsonResponses[] = [
        'prompt-123' => [
            'outputs' => [
                'save_image' => [
                    'images' => [
                        [
                            'filename' => 'one.png',
                            'subfolder' => '',
                            'type' => 'output',
                        ],
                        [
                            'filename' => 'two.png',
                            'subfolder' => 'nested',
                            'type' => 'temp',
                        ],
                    ],
                ],
            ],
        ],
    ];
    $client->bytesResponses = ['one-bytes', 'two-bytes'];

    $result = $client->queueAndWaitImages([
        'save_image' => [
            '_meta' => [
                'title' => 'Save Image',
            ],
            'inputs' => [],
        ],
    ], 'Save Image');

    expect($result)->toBe([
        'one.png' => 'one-bytes',
        'two.png' => 'two-bytes',
    ])->and($client->jsonRequests[0])->toMatchArray([
        'method' => 'GET',
        'path' => '/history/prompt-123',
    ])->and($client->bytesRequests)->toHaveCount(2);
});

it('posts interrupt without requiring a json response body', function () {
    $client = new FakeComfyHttpClient('localhost:8188');

    $client->interrupt();

    expect($client->httpRequests[0])->toMatchArray([
        'method' => 'POST',
        'path' => '/interrupt',
    ]);
});

it('uploads an image with the expected multipart fields', function () {
    $client = new FakeComfyHttpClient('localhost:8188');
    $client->multipartResponses[] = ['name' => 'ComfyUI_temp.png'];

    $result = $client->uploadImage(__FILE__, 'inputs');

    expect($result)->toBe(['name' => 'ComfyUI_temp.png'])
        ->and($client->multipartRequests[0])->toMatchArray([
            'method' => 'POST',
            'path' => '/upload/image',
            'fields' => [
                'subfolder' => 'inputs',
            ],
            'files' => [
                'image' => [
                    'path' => __FILE__,
                    'filename' => basename(__FILE__),
                ],
            ],
        ]);
});

it('builds native multipart request bodies for uploads', function () {
    $client = new FakeComfyHttpClient('localhost:8188');

    [$body, $contentType] = $client->exposeMultipartBody([
        'subfolder' => 'inputs',
    ], [
        'image' => [
            'path' => __FILE__,
            'filename' => 'client-test.php',
        ],
    ]);

    expect(Str::startsWith($contentType, 'multipart/form-data; boundary='))->toBeTrue()
        ->and($body)->toContain('name="subfolder"')
        ->and($body)->toContain('inputs')
        ->and($body)->toContain('name="image"; filename="client-test.php"');
});

it('builds http and websocket urls from full server addresses', function () {
    $client = new FakeComfyHttpClient(
        'https://example.test/comfy?token=proxy-token',
        username: 'alice',
        password: 'secret',
    );

    expect($client->exposeHttpUrl('/view', ['filename' => 'a b.png']))->toBe(
        'https://example.test/comfy/view?token=proxy-token&filename=a+b.png'
    )->and($client->exposeWebSocketUrl('client-123'))->toBe(
        'wss://alice:secret@example.test/comfy/ws?token=proxy-token&clientId=client-123'
    );
});
