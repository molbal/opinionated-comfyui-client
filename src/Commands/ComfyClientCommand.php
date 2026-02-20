<?php

namespace Molbal\ComfyClient\Commands;

use Illuminate\Console\Command;

class ComfyClientCommand extends Command
{
    public $signature = 'opinionated-comfyui-client';

    public $description = 'My command';

    public function handle(): int
    {
        $this->comment('All done');

        return self::SUCCESS;
    }
}
