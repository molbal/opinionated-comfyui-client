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
//            ->hasViews()
//            ->hasMigration('create_opinionated_comfyui_client_table')
            ->hasCommand(ComfyClientVerifyCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(ComfyClient::class, function ($app) {
            return new ComfyClient;
        });
    }
}
