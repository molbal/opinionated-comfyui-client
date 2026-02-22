<?php

namespace Molbal\ComfyClient\Commands;

use Illuminate\Console\Command;
use Molbal\ComfyClient\ComfyClient;

class ComfyClientVerifyCommand extends Command
{
    public $signature = 'comfyui:verify';

    public $description = 'Verify connection to ComfyUI server';

    public function handle(ComfyClient $client): int
    {
        $this->info("Verifying connection to ComfyUI at: {$client->getServerAddress()}");
        $this->info("Using Client ID: {$client->getClientId()}");

        if ($client->verifyConnection()) {
            $this->info('Connection verified successfully!');

            return self::SUCCESS;
        }

        $this->error('Failed to connect to ComfyUI server.');

        return self::FAILURE;
    }
}
