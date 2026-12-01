<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets;

use AbeTwoThree\IconifySets\Commands\GenerateCommand;
use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Sync\GitHubClient;
use AbeTwoThree\IconifySets\Sync\PackagistClient;
use AbeTwoThree\IconifySets\Sync\SetRepositoryFactory;
use AbeTwoThree\IconifySets\Sync\SizeGuard;
use Illuminate\Support\Facades\Config;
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
     * Binds the installed iconify/json source, the size guard and the API clients, resolved only when first needed.
     */
    public function packageRegistered(): void
    {
        $this->app->singleton(IconifySource::class, static fn (): IconifySource => IconifySource::installed());
        $this->app->bind(SizeGuard::class, static fn (): SizeGuard => new SizeGuard(
            Config::integer('iconify-sets.size_limit'),
            Config::integer('iconify-sets.size_warning'),
        ));
        $this->app->bind(PackagistClient::class, static fn (): PackagistClient => new PackagistClient(
            Config::string('iconify-sets.packagist.username'),
            Config::string('iconify-sets.packagist.token'),
        ));
        $this->app->bind(GitHubClient::class, static fn (): GitHubClient => new GitHubClient(
            Config::string('iconify-sets.github.token'),
            Config::string('iconify-sets.github.repository_token'),
        ));
        $this->app->bind(SetRepositoryFactory::class, static fn (): SetRepositoryFactory => new SetRepositoryFactory(
            Config::string('iconify-sets.remote_url'),
            Config::string('iconify-sets.work_path'),
            Config::string('iconify-sets.git.name'),
            Config::string('iconify-sets.git.email'),
        ));
    }
}
