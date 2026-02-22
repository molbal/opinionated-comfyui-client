<?php

namespace Molbal\ComfyClient;

use Illuminate\Support\Str;
use WebSocket\Client;
use WebSocket\Middleware\CloseHandler;
use WebSocket\Middleware\PingResponder;

class ComfyClient
{
    protected string $serverAddress;

    protected string $clientId;

    protected ?Client $wsClient = null;

    public function __construct(?string $serverAddress = null, ?string $clientId = null)
    {
        $this->serverAddress = $serverAddress ?? config('opinionated-comfyui-client.server_address', 'localhost:8188');
        $this->clientId = $clientId ?? config('opinionated-comfyui-client.client_id') ?? (string) Str::uuid();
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

        $url = "ws://{$this->serverAddress}/ws?clientId={$this->clientId}";

        $this->wsClient = new Client($url);
        $this->wsClient
            ->addMiddleware(new CloseHandler)
            ->addMiddleware(new PingResponder);

        return $this->wsClient;
    }

    public function disconnect(): void
    {
        if ($this->wsClient) {
            $this->wsClient->close();
            $this->wsClient = null;
        }
    }

    public function verifyConnection(): bool
    {
        try {
            $this->connect();

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}
