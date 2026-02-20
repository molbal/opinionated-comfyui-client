<?php

namespace Molbal\ComfyClient\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @see \Molbal\ComfyClient\ComfyClient
 */
class ComfyClient extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Molbal\ComfyClient\ComfyClient::class;
    }
}
