<?php

declare(strict_types=1);

namespace AbeTwoThree\IconifySets;

use AbeTwoThree\IconifySets\Commands\GenerateCommand;
use AbeTwoThree\IconifySets\Commands\SyncCommand;
use AbeTwoThree\IconifySets\Sets\Generator;
use AbeTwoThree\IconifySets\Source\IconifySource;
use AbeTwoThree\IconifySets\Sync\ContentHasher;
use AbeTwoThree\IconifySets\Sync\GitHubClient;
use AbeTwoThree\IconifySets\Sync\PackagistClient;
use AbeTwoThree\IconifySets\Sync\SetPublisher;
use AbeTwoThree\IconifySets\Sync\SetRepositoryFactory;
use AbeTwoThree\IconifySets\Sync\SizeGuard;
use AbeTwoThree\IconifySets\Sync\SyncRunner;
use Illuminate\Contracts\Foundation\Application;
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
            ->hasCommand(GenerateCommand::class)
            ->hasCommand(SyncCommand::class);
    }

    /**
     * Binds the installed iconify/json source, the size guard, the API clients and the sync runner, resolved lazily.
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
        $this->app->bind(SetPublisher::class, static fn (Application $app): SetPublisher => new SetPublisher(
            $app->make(GitHubClient::class),
            $app->make(PackagistClient::class),
            $app->make(SetRepositoryFactory::class),
            Config::string('iconify-sets.organization'),
            Config::integer('iconify-sets.create_delay_ms'),
        ));
        $this->app->bind(SyncRunner::class, static fn (Application $app): SyncRunner => new SyncRunner(
            $app->make(IconifySource::class),
            $app->make(Generator::class),
            $app->make(ContentHasher::class),
            $app->make(SizeGuard::class),
            $app->make(SetPublisher::class),
            $app->make(PackagistClient::class),
            $app->make(GitHubClient::class),
            Config::string('iconify-sets.output_path'),
            Config::string('iconify-sets.manifest_path'),
            Config::string('iconify-sets.repository'),
            Config::integer('iconify-sets.lag_days'),
        ));
    }
}
