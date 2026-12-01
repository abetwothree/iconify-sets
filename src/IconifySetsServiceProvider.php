<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class IconifySetsServiceProvider extends PackageServiceProvider
{
    /**
     * Registers the package name, config file and views.
     */
    public function configurePackage(Package $package): void
    {
        $package
            ->name('iconify-sets')
            ->hasConfigFile()
            ->hasViews();
    }
}
