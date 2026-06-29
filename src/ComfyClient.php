<?php

namespace Molbal\ComfyClient;

use Illuminate\Support\Str;
use JsonException;
use Molbal\ComfyClient\Exceptions\ComfyApiError;
use Molbal\ComfyClient\Pipelines\SimpleText2Image\BaseSimpleText2ImagePipeline;
use Stringable;
use Throwable;
use WebSocket\Client;
use WebSocket\Middleware\CloseHandler;
use WebSocket\Middleware\PingResponder;

class ComfyClient
{
    protected string $serverAddress;

    protected string $clientId;

    protected ?Client $wsClient = null;

    protected ?string $username;

    protected string $password;

    protected ?int $wsMaxSize;

    public function __construct(
        ?string $serverAddress = null,
        ?string $clientId = null,
        ?string $username = null,
        ?string $password = null,
        ?int $wsMaxSize = null,
    ) {
        $configuredWsMaxSize = config('opinionated-comfyui-client.ws_max_size');
        $configuredUsername = $username ?? config('opinionated-comfyui-client.username');

        $this->serverAddress = $serverAddress ?? config('opinionated-comfyui-client.server_address', 'localhost:8188');
        $this->clientId = $clientId ?? config('opinionated-comfyui-client.client_id') ?? (string) Str::uuid();
        $this->username = $configuredUsername === null || $configuredUsername === '' ? null : (string) $configuredUsername;
        $this->password = (string) ($password ?? config('opinionated-comfyui-client.password', ''));
        $this->wsMaxSize = $wsMaxSize ?? ($configuredWsMaxSize === null || $configuredWsMaxSize === '' ? null : (int) $configuredWsMaxSize);
    }

    /**
     * @param  array<string, mixed>|BaseSimpleText2ImagePipeline  $prompt
     * @return array<string, mixed>
     */
    public function queuePrompt(array|BaseSimpleText2ImagePipeline $prompt, ?string $clientId = null): array
    {
        $payload = ['prompt' => $this->workflowFromPrompt($prompt)];

        if ($clientId !== null) {
            $payload['client_id'] = $clientId;
        }

        return $this->requestJson('POST', '/prompt', payload: $payload);
    }

    /**
     * Queue a prompt, listen to ComfyUI's WebSocket events, and return binary images sent by websocket nodes.
     *
     * @param  array<string, mixed>|BaseSimpleText2ImagePipeline  $prompt
     * @return array{0: string, 1: array<int, string>}
     */
    public function queuePromptAndWait(array|BaseSimpleText2ImagePipeline $prompt): array
    {
        $clientId = (string) Str::uuid();
        $response = $this->queuePrompt($prompt, $clientId);
        $promptId = $response['prompt_id'] ?? null;

        if (! is_string($promptId) || $promptId === '') {
            throw new ComfyApiError('ComfyUI response did not include a prompt_id.');
        }

        $images = [];
        $client = $this->makeWebSocketClient($clientId);

        try {
            while (true) {
                $message = $client->receive();
                $opcode = $message->getOpcode();
                $content = $message->getContent();

                if ($opcode === 'text') {
                    $payload = $this->decodeWebSocketPayload($content);
                    $type = $payload['type'] ?? null;

                    if ($type === 'crystools.monitor') {
                        continue;
                    }

                    if ($type === 'execution_error') {
                        $data = $payload['data'] ?? [];

                        if (($data['prompt_id'] ?? null) === $promptId) {
                            $message = $data['exception_message'] ?? 'Execution error occurred.';

                            throw new ComfyApiError((string) $message);
                        }
                    }

                    if ($type === 'status') {
                        $queueRemaining = $payload['data']['status']['exec_info']['queue_remaining'] ?? null;

                        if ($queueRemaining === 0) {
                            return [$promptId, $images];
                        }
                    }

                    if ($type === 'executing') {
                        $data = $payload['data'] ?? [];

                        if (($data['node'] ?? false) === null && ($data['prompt_id'] ?? null) === $promptId) {
                            return [$promptId, $images];
                        }
                    }

                    continue;
                }

                if ($opcode === 'binary') {
                    $images[] = substr($content, 8);

                    continue;
                }

                throw new ComfyApiError("Unexpected WebSocket message opcode {$opcode}.");
            }
        } finally {
            $this->closeWebSocketClient($client);
        }
    }

    /**
     * @param  array<string, mixed>|BaseSimpleText2ImagePipeline  $prompt
     * @return array<string, string>
     */
    public function queueAndWaitImages(array|BaseSimpleText2ImagePipeline $prompt, string $outputNodeTitle): array
    {
        $workflow = $this->workflowFromPrompt($prompt);
        [$promptId, $images] = $this->queuePromptAndWait($workflow);

        if ($images !== []) {
            $result = [];

            foreach ($images as $index => $image) {
                $result[(string) $index] = $image;
            }

            return $result;
        }

        $history = $this->getHistory($promptId);
        $outputNodeId = $this->getWorkflowNodeIdByTitle($workflow, $outputNodeTitle);
        $resultNode = $history[$promptId]['outputs'][$outputNodeId] ?? null;

        if (! is_array($resultNode)) {
            throw new ComfyApiError("History for prompt {$promptId} does not contain output node {$outputNodeId}.");
        }

        $outputs = $resultNode['images'] ?? $resultNode['gifs'] ?? $resultNode['audio'] ?? null;

        if (! is_array($outputs)) {
            throw new ComfyApiError("Output node {$outputNodeId} did not return images, gifs, or audio.");
        }

        $result = [];

        foreach ($outputs as $output) {
            if (! is_array($output) || ! isset($output['filename'])) {
                continue;
            }

            $filename = (string) $output['filename'];
            $result[$filename] = $this->getImage(
                $filename,
                (string) ($output['subfolder'] ?? ''),
                (string) ($output['type'] ?? 'output'),
            );
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function getQueue(): array
    {
        return $this->requestJson('GET', '/queue');
    }

    public function getQueueSizeBefore(string $promptId): int
    {
        $queue = $this->getQueue();

        foreach ($queue['queue_running'] ?? [] as $queueItem) {
            if (($queueItem[1] ?? null) === $promptId) {
                return 0;
            }
        }

        $position = 1;

        foreach ($queue['queue_pending'] ?? [] as $queueItem) {
            if (($queueItem[1] ?? null) === $promptId) {
                return $position;
            }

            $position++;
        }

        throw new ComfyApiError("Prompt {$promptId} is not in the queue.");
    }

    /**
     * @return array<string, mixed>
     */
    public function getHistory(string $promptId): array
    {
        return $this->requestJson('GET', '/history/'.$this->encodePathSegment($promptId));
    }

    public function getImage(string $filename, string $subfolder, string $folderType): string
    {
        return $this->requestBytes('GET', '/view', [
            'filename' => $filename,
            'subfolder' => $subfolder,
            'type' => $folderType,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getObjectInfo(?string $nodeType = null): array
    {
        $path = $nodeType === null
            ? '/object_info'
            : '/object_info/'.$this->encodePathSegment($nodeType);

        return $this->requestJson('GET', $path);
    }

    /**
     * @return array<string, mixed>
     */
    public function getSystemStats(): array
    {
        return $this->requestJson('GET', '/system_stats');
    }

    /**
     * @return array<int|string, mixed>
     */
    public function getEmbeddings(): array
    {
        return $this->requestJson('GET', '/embeddings');
    }

    public function interrupt(): void
    {
        $this->sendHttpRequest('POST', '/interrupt');
    }

    /**
     * @return array<string, mixed>
     */
    public function uploadImage(string|Stringable $filename, string $subfolder = 'default_upload_folder'): array
    {
        $path = (string) $filename;

        if (! is_file($path) || ! is_readable($path)) {
            throw new ComfyApiError("Image file {$path} is not readable.");
        }

        return $this->requestMultipartJson('POST', '/upload/image', fields: [
            'subfolder' => $subfolder,
        ], files: [
            'image' => [
                'path' => $path,
                'filename' => basename($path),
            ],
        ]);
    }

    public function getServerAddress(): string
    {
        return $this->serverAddress;
    }

    public function getClientId(): string
    {
        return $this->clientId;
    }

    public function connect(): Client
    {
        if ($this->wsClient) {
            return $this->wsClient;
        }

        $this->wsClient = $this->makeWebSocketClient($this->clientId);

        return $this->wsClient;
    }

    public function disconnect(): void
    {
        if ($this->wsClient) {
            $this->closeWebSocketClient($this->wsClient);
            $this->wsClient = null;
        }
    }

    public function verifyConnection(): bool
    {
        try {
            $this->connect()->connect();
            $this->disconnect();

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    protected function makeWebSocketClient(string $clientId): Client
    {
        $client = new Client($this->buildWebSocketUrl($clientId));

        if ($this->wsMaxSize !== null) {
            $client->setFrameSize($this->wsMaxSize);
        }

        $client
            ->addMiddleware(new CloseHandler)
            ->addMiddleware(new PingResponder);

        return $client;
    }

    protected function closeWebSocketClient(Client $client): void
    {
        try {
            if ($client->isConnected()) {
                $client->close();
                $client->disconnect();
            }
        } catch (Throwable) {
            // Ignore close failures; callers already have the useful result or exception.
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>|null  $payload
     * @return array<string, mixed>
     */
    protected function requestJson(string $method, string $path, array $query = [], ?array $payload = null): array
    {
        $response = $this->sendHttpRequest($method, $path, $query, [
            'headers' => ['Accept: application/json'],
            'body' => $payload === null ? null : $this->encodeJson($payload),
            'content_type' => $payload === null ? null : 'application/json',
        ]);

        if ($response['body'] === '') {
            return [];
        }

        try {
            $decoded = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ComfyApiError('ComfyUI returned invalid JSON.', previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new ComfyApiError('ComfyUI JSON response was not an object or array.');
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function requestBytes(string $method, string $path, array $query = []): string
    {
        return $this->sendHttpRequest($method, $path, $query, [
            'headers' => ['Accept: */*'],
        ])['body'];
    }

    /**
     * @param  array<string, scalar|null>  $query
     * @param  array<string, string>  $fields
     * @param  array<string, array{path: string, filename: string}>  $files
     * @return array<string, mixed>
     */
    protected function requestMultipartJson(
        string $method,
        string $path,
        array $query = [],
        array $fields = [],
        array $files = [],
    ): array {
        $response = $this->sendHttpRequest($method, $path, $query, [
            'headers' => ['Accept: application/json'],
            'multipart' => [
                'fields' => $fields,
                'files' => $files,
            ],
        ]);

        if ($response['body'] === '') {
            return [];
        }

        try {
            $decoded = json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ComfyApiError('ComfyUI returned invalid JSON.', previous: $exception);
        }

        if (! is_array($decoded)) {
            throw new ComfyApiError('ComfyUI JSON response was not an object or array.');
        }

        return $decoded;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array{headers?: array<int, string>, body?: string|null, content_type?: string|null, multipart?: array{fields: array<string, string>, files: array<string, array{path: string, filename: string}>}}  $options
     * @return array{status: int, reason: string, body: string}
     */
    protected function sendHttpRequest(string $method, string $path, array $query = [], array $options = []): array
    {
        $url = $this->buildHttpUrl($path, $query);
        $headers = $options['headers'] ?? [];
        $body = $options['body'] ?? null;
        $multipart = $options['multipart'] ?? null;
        $contentType = $options['content_type'] ?? null;

        if (is_array($multipart)) {
            [$body, $contentType] = $this->buildMultipartBody(
                $multipart['fields'] ?? [],
                $multipart['files'] ?? [],
            );
        }

        if ($contentType !== null) {
            $headers[] = "Content-Type: {$contentType}";
        }

        if ($this->username !== null && $this->username !== '') {
            $headers[] = 'Authorization: Basic '.base64_encode("{$this->username}:{$this->password}");
        }

        if ($body !== null) {
            $headers[] = 'Content-Length: '.strlen($body);
        }

        $contextOptions = [
            'http' => [
                'method' => strtoupper($method),
                'header' => implode("\r\n", $headers),
                'ignore_errors' => true,
            ],
        ];

        if ($body !== null) {
            $contextOptions['http']['content'] = $body;
        }

        $context = stream_context_create($contextOptions);
        $responseBody = @file_get_contents($url, false, $context);

        if ($responseBody === false) {
            $error = error_get_last();
            $message = $error['message'] ?? 'Unknown transport error.';

            throw new ComfyApiError("Request to {$url} failed: {$message}");
        }

        $responseHeaders = $http_response_header ?? [];
        $statusCode = $this->statusCodeFromHeaders($responseHeaders);
        $reason = $this->reasonPhraseFromHeaders(implode("\n", $responseHeaders));

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new ComfyApiError("Request failed with status code {$statusCode}: {$reason}");
        }

        return [
            'status' => $statusCode,
            'reason' => $reason,
            'body' => $responseBody,
        ];
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, array{path: string, filename: string}>  $files
     * @return array{0: string, 1: string}
     */
    protected function buildMultipartBody(array $fields, array $files): array
    {
        $boundary = 'opinionated-comfyui-client-'.bin2hex(random_bytes(16));
        $body = '';

        foreach ($fields as $name => $value) {
            $body .= "--{$boundary}\r\n";
            $body .= 'Content-Disposition: form-data; name="'.$this->escapeMultipartName($name)."\"\r\n\r\n";
            $body .= $value."\r\n";
        }

        foreach ($files as $name => $file) {
            $contents = file_get_contents($file['path']);

            if ($contents === false) {
                throw new ComfyApiError("Unable to read upload file {$file['path']}.");
            }

            $mimeType = function_exists('mime_content_type')
                ? (mime_content_type($file['path']) ?: 'application/octet-stream')
                : 'application/octet-stream';

            $body .= "--{$boundary}\r\n";
            $body .= 'Content-Disposition: form-data; name="'.$this->escapeMultipartName($name).'"; filename="'.$this->escapeMultipartName($file['filename'])."\"\r\n";
            $body .= "Content-Type: {$mimeType}\r\n\r\n";
            $body .= $contents."\r\n";
        }

        $body .= "--{$boundary}--\r\n";

        return [$body, "multipart/form-data; boundary={$boundary}"];
    }

    protected function escapeMultipartName(string $value): string
    {
        return str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\"', '', ''], $value);
    }

    /**
     * @param  array<int, string>  $headers
     */
    protected function statusCodeFromHeaders(array $headers): int
    {
        for ($i = count($headers) - 1; $i >= 0; $i--) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headers[$i], $matches) === 1) {
                return (int) $matches[1];
            }
        }

        throw new ComfyApiError('ComfyUI response did not include an HTTP status code.');
    }

    /**
     * @param  array<string, mixed>|BaseSimpleText2ImagePipeline  $prompt
     * @return array<string, mixed>
     */
    protected function workflowFromPrompt(array|BaseSimpleText2ImagePipeline $prompt): array
    {
        if ($prompt instanceof BaseSimpleText2ImagePipeline) {
            return $prompt->getWorkflow();
        }

        return $prompt;
    }

    /**
     * @param  array<string, mixed>  $workflow
     */
    protected function getWorkflowNodeIdByTitle(array $workflow, string $title): string
    {
        if (array_key_exists($title, $workflow)) {
            return $title;
        }

        foreach ($workflow as $nodeId => $node) {
            if (is_array($node) && ($node['_meta']['title'] ?? null) === $title) {
                return (string) $nodeId;
            }
        }

        throw new ComfyApiError("Workflow output node {$title} was not found.");
    }

    /**
     * @return array<string, mixed>
     */
    protected function decodeWebSocketPayload(string $content): array
    {
        try {
            $payload = json_decode($content, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ComfyApiError('ComfyUI sent an invalid JSON WebSocket message.', previous: $exception);
        }

        if (! is_array($payload)) {
            throw new ComfyApiError('ComfyUI sent a non-object WebSocket message.');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    protected function encodeJson(array $payload): string
    {
        try {
            return json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new ComfyApiError('Unable to encode ComfyUI request payload.', previous: $exception);
        }
    }

    /**
     * @param  array<string, mixed>  $query
     */
    protected function buildHttpUrl(string $path, array $query = []): string
    {
        $parts = $this->parsedHttpServerAddress();
        $baseQuery = $this->queryFromParts($parts);
        $query = array_merge($baseQuery, $query);
        $basePath = rtrim($parts['path'] ?? '', '/');
        $path = '/'.ltrim($path, '/');
        $url = $this->originFromParts($parts).$basePath.$path;

        if ($query !== []) {
            $url .= '?'.http_build_query($query);
        }

        return $url;
    }

    protected function buildWebSocketUrl(string $clientId): string
    {
        $parts = $this->parsedHttpServerAddress();
        $scheme = strtolower((string) ($parts['scheme'] ?? 'http')) === 'https' ? 'wss' : 'ws';
        $basePath = rtrim($parts['path'] ?? '', '/');
        $query = array_merge($this->queryFromParts($parts), ['clientId' => $clientId]);

        return $this->originFromParts($parts, $scheme, includeConfiguredAuth: true)
            .$basePath
            .'/ws?'
            .http_build_query($query);
    }

    /**
     * @return array<string, mixed>
     */
    protected function parsedHttpServerAddress(): array
    {
        $address = trim($this->serverAddress);

        if (str_starts_with($address, 'ws://')) {
            $address = 'http://'.substr($address, 5);
        } elseif (str_starts_with($address, 'wss://')) {
            $address = 'https://'.substr($address, 6);
        } elseif (! preg_match('#^https?://#i', $address)) {
            $address = "http://{$address}";
        }

        $parts = parse_url($address);

        if (! is_array($parts) || ! isset($parts['host'])) {
            throw new ComfyApiError("Invalid ComfyUI server address {$this->serverAddress}.");
        }

        return $parts;
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    protected function originFromParts(array $parts, ?string $scheme = null, bool $includeConfiguredAuth = false): string
    {
        $scheme ??= (string) ($parts['scheme'] ?? 'http');
        $userInfo = '';

        if ($includeConfiguredAuth && $this->username !== null && $this->username !== '') {
            $userInfo = rawurlencode($this->username).':'.rawurlencode($this->password).'@';
        } elseif (isset($parts['user'])) {
            $userInfo = (string) $parts['user'];

            if (isset($parts['pass'])) {
                $userInfo .= ':'.$parts['pass'];
            }

            $userInfo .= '@';
        }

        $port = isset($parts['port']) ? ':'.$parts['port'] : '';

        return "{$scheme}://{$userInfo}{$parts['host']}{$port}";
    }

    /**
     * @param  array<string, mixed>  $parts
     * @return array<string, mixed>
     */
    protected function queryFromParts(array $parts): array
    {
        if (! isset($parts['query'])) {
            return [];
        }

        parse_str((string) $parts['query'], $query);

        return $query;
    }

    protected function encodePathSegment(string $segment): string
    {
        return rawurlencode($segment);
    }

    protected function reasonPhraseFromHeaders(string $headers): string
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($headers));

        if ($lines === false) {
            return 'Unknown';
        }

        for ($i = count($lines) - 1; $i >= 0; $i--) {
            if (preg_match('#^HTTP/\S+\s+\d{3}\s*(.*)$#', $lines[$i], $matches) === 1) {
                return $matches[1] === '' ? 'Unknown' : $matches[1];
            }
        }

        return 'Unknown';
    }
}
