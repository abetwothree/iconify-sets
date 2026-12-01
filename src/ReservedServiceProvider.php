<?php

declare(strict_types=1);

namespace IconifySet\Reserved;

use IconifySet\Reserved\Commands\ReservedCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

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
