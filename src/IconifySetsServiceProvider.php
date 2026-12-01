<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets;

use AbeTwoThree\IconifySets\Commands\GenerateCommand;
use AbeTwoThree\IconifySets\Source\IconifySource;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class IconifySetsServiceProvider extends PackageServiceProvider
{
    /**
     * Registers the package name, config file, views and commands.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name('iconify-sets')
            ->hasConfigFile()
            ->hasViews()
            ->hasCommand(GenerateCommand::class);
    }

    /**
     * Binds the installed iconify/json source, resolved only when first needed.
     */
    public function packageRegistered(): void
    {
        $this->app->singleton(IconifySource::class, static fn (): IconifySource => IconifySource::installed());
    }
}
