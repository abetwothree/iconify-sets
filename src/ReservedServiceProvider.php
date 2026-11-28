<?php

namespace IconifySet\Reserved;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use IconifySet\Reserved\Commands\ReservedCommand;

class ReservedServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        /*
         * This class is a Package Service Provider
         *
         * More info: https://github.com/spatie/laravel-package-tools
         */
        $package
            ->name('reserved')
            ->hasConfigFile()
            ->hasViews()
            ->hasMigration('create_reserved_table')
            ->hasCommand(ReservedCommand::class);
    }
}
