<?php

namespace Molbal\ComfyClient;

use Molbal\ComfyClient\Commands\ComfyClientVerifyCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class ComfyClientServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('opinionated-comfyui-client')
            ->hasConfigFile()
            ->hasCommand(ComfyClientVerifyCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ComfyClient::class, function ($app) {
            return new ComfyClient;
        });
    }

    public function packageBooted(): void
    {
        $this->publishes([
            $this->package->basePath('../resources/workflows') => base_path('resources/workflows/opinionated-comfyui-client'),
        ], 'opinionated-comfyui-client-workflows');
    }
}
